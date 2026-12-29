package com.zillzill.clothes.ui

import android.app.Application
import android.content.Context
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.zillzill.clothes.BuildConfig
import com.zillzill.clothes.data.*
import kotlinx.coroutines.launch
import java.io.File

class StoreViewModel(application: Application) : AndroidViewModel(application) {
    private val store = LocalStore(application)
    private var currentToken: String? = null
    private val client = ApiClient { currentToken }
    private val api get() = client.api

    var isReady by mutableStateOf(false)
        private set
    var isLoadingHome by mutableStateOf(false)
        private set
    var homeError by mutableStateOf<String?>(null)
        private set

    var categories by mutableStateOf<List<CategoryDto>>(emptyList())
        private set
    var homeProducts by mutableStateOf<List<ProductSummary>>(emptyList())
        private set
    var shippingPaise by mutableStateOf(9900)
        private set
    var freeShippingPaise by mutableStateOf(199900)
        private set

    var user by mutableStateOf<UserProfile?>(null)
        private set
    var cart by mutableStateOf<List<CartItem>>(emptyList())
        private set
    var buyNowItem by mutableStateOf<CartItem?>(null)
        private set

    var shopProducts by mutableStateOf<List<ProductSummary>>(emptyList())
        private set
    var shopSubcats by mutableStateOf<List<CategoryDto>>(emptyList())
        private set
    var shopDidYouMean by mutableStateOf("")
        private set
    var isLoadingShop by mutableStateOf(false)
        private set

    var selectedProduct by mutableStateOf<ProductDetailDto?>(null)
        private set
    var isLoadingProduct by mutableStateOf(false)
        private set

    var wishlistProducts by mutableStateOf<List<ProductSummary>>(emptyList())
        private set
    var isLoadingWishlist by mutableStateOf(false)
        private set

    var orders by mutableStateOf<List<OrderSummaryDto>>(emptyList())
        private set
    var selectedOrder by mutableStateOf<OrderDetailDto?>(null)
        private set
    var isLoadingOrders by mutableStateOf(false)
        private set

    var addresses by mutableStateOf<List<AddressDto>>(emptyList())
        private set
    var isLoadingAddresses by mutableStateOf(false)
        private set

    var tickets by mutableStateOf<List<TicketSummaryDto>>(emptyList())
        private set
    var isLoadingTickets by mutableStateOf(false)
        private set
    var selectedTicket by mutableStateOf<TicketDetailDto?>(null)
        private set
    var isLoadingTicketDetail by mutableStateOf(false)
        private set

    var notifications by mutableStateOf<List<NotificationDto>>(emptyList())
        private set
    var isLoadingNotifications by mutableStateOf(false)
        private set

    var toastMessage by mutableStateOf<String?>(null)
        private set

    var availableUpdate by mutableStateOf<AppUpdateDto?>(null)
        private set
    var updateDismissed by mutableStateOf(false)
        private set
    var isCheckingUpdate by mutableStateOf(false)
        private set
    var isDownloadingUpdate by mutableStateOf(false)
        private set
    var updateDownloadProgress by mutableStateOf(0f)
        private set
    var updateError by mutableStateOf<String?>(null)
        private set
    var downloadedApkFile by mutableStateOf<File?>(null)
        private set

    val cartCount: Int get() = cart.sumOf { it.quantity }
    val cartSubtotalPaise: Int get() = cart.sumOf { it.pricePaise * it.quantity }
    val cartShippingPaise: Int
        get() = if (cart.isEmpty() || (freeShippingPaise > 0 && cartSubtotalPaise >= freeShippingPaise)) 0 else shippingPaise
    val cartTotalPaise: Int get() = cartSubtotalPaise + cartShippingPaise
    fun checkoutItems(isBuyNow: Boolean): List<CartItem> = if (isBuyNow) listOfNotNull(buyNowItem) else cart
    fun checkoutTotalPaise(isBuyNow: Boolean): Int {
        val items = checkoutItems(isBuyNow)
        val sub = items.sumOf { it.pricePaise * it.quantity }
        val ship = if (items.isEmpty() || (freeShippingPaise > 0 && sub >= freeShippingPaise)) 0 else shippingPaise
        return sub + ship
    }

    init {
        viewModelScope.launch {
            currentToken = store.getToken()
            cart = store.getCart()
            isReady = true
            loadHome()
        }
    }

    fun showToast(msg: String) {
        toastMessage = msg
    }

    fun clearToast() {
        toastMessage = null
    }

    private fun applyAppUpdate(info: AppUpdateDto?, manual: Boolean) {
        if (info != null && info.versionCode > BuildConfig.VERSION_CODE && info.downloadUrl.isNotBlank()) {
            availableUpdate = info
            if (manual) {
                updateDismissed = false
                updateError = null
            }
        } else {
            availableUpdate = null
            if (manual) {
                showToast("You're on the latest version (v${BuildConfig.VERSION_NAME})")
            }
        }
    }

    fun checkForUpdates(manual: Boolean = true) {
        if (isCheckingUpdate) return
        viewModelScope.launch {
            isCheckingUpdate = true
            runCatching { api.getAppVersion() }
                .onSuccess { res ->
                    if (res.ok) {
                        applyAppUpdate(res.appUpdate, manual = manual)
                    } else if (manual) {
                        showToast(res.error ?: "Could not check for updates.")
                    }
                }
                .onFailure {
                    if (manual) showToast("Could not check for updates.")
                }
            isCheckingUpdate = false
        }
    }

    fun dismissUpdate() {
        if (availableUpdate?.forceUpdate == true) return
        updateDismissed = true
    }

    fun downloadAndInstallUpdate(context: Context) {
        val info = availableUpdate ?: return
        if (isDownloadingUpdate) return
        val existing = downloadedApkFile
        if (existing != null && existing.exists()) {
            installDownloadedApk(context)
            return
        }
        viewModelScope.launch {
            isDownloadingUpdate = true
            updateDownloadProgress = 0f
            updateError = null
            runCatching {
                AppUpdater.downloadApk(context.applicationContext, info.downloadUrl) { progress ->
                    updateDownloadProgress = progress
                }
            }.onSuccess { apkFile ->
                downloadedApkFile = apkFile
                isDownloadingUpdate = false
                installDownloadedApk(context)
            }.onFailure { err ->
                isDownloadingUpdate = false
                updateError = err.localizedMessage ?: "Download failed. Please try again."
            }
        }
    }

    fun installDownloadedApk(context: Context) {
        val apkFile = downloadedApkFile ?: return
        if (!apkFile.exists()) {
            downloadedApkFile = null
            updateError = "Update file was cleared. Tap Update to download again."
            return
        }
        val launched = runCatching { AppUpdater.launchInstaller(context, apkFile) }.getOrElse {
            updateError = it.localizedMessage ?: "Unable to launch installer."
            return
        }
        if (!launched) {
            showToast("Enable 'Install unknown apps' for ZillZill, then return and tap Install Now.")
        }
    }


    fun loadHome() {
        viewModelScope.launch {
            isLoadingHome = true
            homeError = null
            runCatching { api.getHome() }
                .onSuccess { res ->
                    if (res.ok) {
                        categories = res.categories
                        homeProducts = res.products
                        shippingPaise = res.shippingPaise
                        freeShippingPaise = res.freeShippingPaise
                        user = res.user
                        if (res.user != null && res.cart != null) {
                            cart = res.cart
                            store.saveCart(res.cart)
                        }
                        applyAppUpdate(res.appUpdate, manual = false)
                    } else {
                        homeError = res.error ?: "Unable to load storefront."
                    }
                }
                .onFailure {
                    homeError = it.localizedMessage ?: "Check your internet connection."
                }
            isLoadingHome = false
        }
    }

    fun refreshMe() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            runCatching { api.me() }
                .onSuccess { res ->
                    if (res.ok && res.user != null) {
                        user = res.user
                    }
                }
        }
    }

    fun loadShop(query: String = "", categorySlug: String = "", sort: String = "newest") {
        viewModelScope.launch {
            isLoadingShop = true
            shopDidYouMean = ""
            runCatching { api.getProducts(query = query.trim(), categorySlug = categorySlug, sort = sort) }
                .onSuccess { res ->
                    if (res.ok) {
                        shopProducts = res.products
                        shopSubcats = res.subcategories
                        shopDidYouMean = res.didYouMean
                    }
                }
                .onFailure {
                    showToast("Couldn't load products.")
                }
            isLoadingShop = false
        }
    }

    fun loadProduct(id: Int) {
        viewModelScope.launch {
            isLoadingProduct = true
            selectedProduct = null
            runCatching { api.getProduct(id) }
                .onSuccess { res ->
                    if (res.ok && res.product != null) {
                        selectedProduct = res.product
                    } else {
                        showToast(res.error ?: "Product not found.")
                    }
                }
                .onFailure {
                    showToast("Failed to load product details.")
                }
            isLoadingProduct = false
        }
    }

    var lastCheckedPin by mutableStateOf("")
        private set

    fun checkPincode(pin: String, onResult: (PincodeResponse) -> Unit) {
        val cleanPin = pin.filter(Char::isDigit).take(6)
        viewModelScope.launch {
            runCatching { api.checkPincode(cleanPin, cartSubtotalPaise) }
                .onSuccess { res ->
                    if (res.ok && cleanPin.length == 6 && !cleanPin.startsWith("0")) {
                        lastCheckedPin = cleanPin
                    }
                    onResult(res)
                }
                .onFailure { onResult(PincodeResponse(ok = false, error = "Enter a valid 6-digit PIN code.")) }
        }
    }

    fun submitReview(
        productId: Int,
        rating: Int,
        name: String,
        email: String,
        title: String,
        body: String,
        onSuccess: (String) -> Unit,
        onError: (String) -> Unit,
    ) {
        viewModelScope.launch {
            runCatching {
                api.submitReview(
                    ReviewSubmitRequest(
                        productId = productId,
                        rating = rating,
                        name = name.trim(),
                        email = email.trim(),
                        title = title.trim(),
                        body = body.trim(),
                    )
                )
            }.onSuccess { res ->
                if (res.ok) {
                    val msg = res.message ?: "Thank you! Your review has been published."
                    showToast(msg)
                    loadProduct(productId)
                    onSuccess(msg)
                } else {
                    onError(res.error ?: "Could not submit review.")
                }
            }.onFailure {
                onError("Network error while submitting review.")
            }
        }
    }

    fun loadCart() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            runCatching { api.getCart() }
                .onSuccess { res ->
                    if (res.ok) {
                        cart = res.items
                        store.saveCart(res.items)
                    }
                }
        }
    }

    private fun syncGuestCartOnLogin() {
        if (currentToken.isNullOrBlank()) return
        val guestItems = cart
        viewModelScope.launch {
            if (guestItems.isNotEmpty()) {
                runCatching {
                    api.cartSync(
                        CartSyncRequest(
                            guestItems.map { CheckoutItemPayload(it.productId, it.size, it.quantity) }
                        )
                    )
                }.onSuccess { res ->
                    if (res.ok) {
                        cart = res.items
                        store.saveCart(res.items)
                    }
                }
            } else {
                runCatching { api.getCart() }
                    .onSuccess { res ->
                        if (res.ok) {
                            cart = res.items
                            store.saveCart(res.items)
                        }
                    }
            }
        }
    }

    fun addToCart(product: ProductDetailDto, size: String, maxStock: Int) {
        if (maxStock <= 0) {
            showToast("This size is currently sold out.")
            return
        }
        val current = cart.toMutableList()
        val idx = current.indexOfFirst { it.productId == product.id && it.size == size }
        if (idx >= 0) {
            val existing = current[idx]
            val newQty = (existing.quantity + 1).coerceAtMost(maxStock)
            current[idx] = existing.copy(quantity = newQty, maxStock = maxStock)
        } else {
            current.add(
                CartItem(
                    productId = product.id,
                    name = product.name,
                    color = product.color,
                    image = product.gallery.firstOrNull() ?: product.image,
                    size = size,
                    pricePaise = product.pricePaise,
                    quantity = 1,
                    maxStock = maxStock,
                )
            )
        }
        cart = current
        viewModelScope.launch {
            store.saveCart(current)
            if (!currentToken.isNullOrBlank()) {
                runCatching { api.cartAdd(CartItemRequest(product.id, size, 1)) }
                    .onSuccess { res ->
                        if (res.ok) {
                            cart = res.items
                            store.saveCart(res.items)
                        }
                    }
            }
        }
        showToast("Added to bag")
    }

    fun updateCartQty(productId: Int, size: String, delta: Int) {
        var nextQty = 0
        val current = cart.mapNotNull { item ->
            if (item.productId == productId && item.size == size) {
                val next = item.quantity + delta
                nextQty = if (next <= 0) 0 else next.coerceAtMost(item.maxStock.coerceAtLeast(1))
                if (nextQty <= 0) null else item.copy(quantity = nextQty)
            } else item
        }
        cart = current
        viewModelScope.launch {
            store.saveCart(current)
            if (!currentToken.isNullOrBlank()) {
                runCatching { api.cartUpdate(CartItemRequest(productId, size, nextQty)) }
                    .onSuccess { res ->
                        if (res.ok) {
                            cart = res.items
                            store.saveCart(res.items)
                        }
                    }
            }
        }
    }

    fun removeFromCart(productId: Int, size: String) {
        val current = cart.filterNot { it.productId == productId && it.size == size }
        cart = current
        viewModelScope.launch {
            store.saveCart(current)
            if (!currentToken.isNullOrBlank()) {
                runCatching { api.cartUpdate(CartItemRequest(productId, size, 0)) }
                    .onSuccess { res ->
                        if (res.ok) {
                            cart = res.items
                            store.saveCart(res.items)
                        }
                    }
            }
        }
    }

    fun startBuyNow(product: ProductDetailDto, size: String, maxStock: Int): Boolean {
        if (maxStock <= 0) {
            showToast("This size is currently sold out.")
            return false
        }
        buyNowItem = CartItem(
            productId = product.id,
            name = product.name,
            color = product.color,
            image = product.gallery.firstOrNull() ?: product.image,
            size = size,
            pricePaise = product.pricePaise,
            quantity = 1,
            maxStock = maxStock,
        )
        return true
    }

    fun clearCart() {
        cart = emptyList()
        viewModelScope.launch {
            store.saveCart(emptyList())
            if (!currentToken.isNullOrBlank()) {
                runCatching { api.cartClear() }
            }
        }
    }

    fun placeOrder(
        name: String,
        email: String,
        phone: String,
        address: String,
        city: String,
        state: String,
        pin: String,
        isBuyNow: Boolean = false,
        paymentMethod: String = "cod",
        onSuccess: (String) -> Unit,
        onError: (String) -> Unit,
    ) {
        viewModelScope.launch {
            val targetItems = checkoutItems(isBuyNow)
            val req = CheckoutRequest(
                name = name.trim(),
                email = email.trim(),
                phone = phone.trim(),
                address = address.trim(),
                city = city.trim(),
                state = state.trim(),
                pin = pin.trim(),
                items = targetItems.map { CheckoutItemPayload(it.productId, it.size, it.quantity) },
                isBuyNow = isBuyNow,
                paymentMethod = paymentMethod,
            )
            runCatching { api.checkout(req) }
                .onSuccess { res ->
                    if (res.ok && !res.orderNumber.isNullOrBlank()) {
                        if (isBuyNow) buyNowItem = null else clearCart()
                        loadHome()
                        onSuccess(res.orderNumber)
                    } else {
                        onError(res.error ?: "Could not place order.")
                    }
                }
                .onFailure { onError(it.localizedMessage ?: "Network error while placing order.") }
        }
    }

    fun login(email: String, pass: String, onSuccess: () -> Unit, onError: (String) -> Unit) {
        viewModelScope.launch {
            runCatching { api.login(LoginRequest(email.trim(), pass)) }
                .onSuccess { res ->
                    if (res.ok && !res.token.isNullOrBlank()) {
                        currentToken = res.token
                        store.saveToken(res.token)
                        user = res.user
                        syncGuestCartOnLogin()
                        loadHome()
                        loadWishlist()
                        onSuccess()
                    } else {
                        onError(res.error ?: "Invalid email or password.")
                    }
                }
                .onFailure { onError("Sign in failed. Please check your email and password.") }
        }
    }

    fun register(
        name: String,
        email: String,
        pass: String,
        onOtpRequired: (String) -> Unit,
        onSuccess: () -> Unit,
        onError: (String) -> Unit,
    ) {
        viewModelScope.launch {
            runCatching { api.register(RegisterRequest(name.trim(), email.trim(), pass)) }
                .onSuccess { res ->
                    if (res.ok) {
                        if (res.requiresOtp) {
                            onOtpRequired(res.message ?: "Enter the 6-digit code sent to your email.")
                        } else if (!res.token.isNullOrBlank()) {
                            currentToken = res.token
                            store.saveToken(res.token)
                            user = res.user
                            syncGuestCartOnLogin()
                            loadHome()
                            onSuccess()
                        }
                    } else {
                        onError(res.error ?: "Could not create account.")
                    }
                }
                .onFailure { onError("Registration failed. Please try again.") }
        }
    }

    fun verifyOtp(email: String, otp: String, onSuccess: () -> Unit, onError: (String) -> Unit) {
        viewModelScope.launch {
            runCatching { api.verifyOtp(VerifyOtpRequest(email.trim(), otp.trim())) }
                .onSuccess { res ->
                    if (res.ok && !res.token.isNullOrBlank()) {
                        currentToken = res.token
                        store.saveToken(res.token)
                        user = res.user
                        syncGuestCartOnLogin()
                        loadHome()
                        onSuccess()
                    } else {
                        onError(res.error ?: "Invalid or expired code.")
                    }
                }
                .onFailure { onError("Could not verify code.") }
        }
    }

    fun logout() {
        viewModelScope.launch {
            runCatching { api.logout() }
            currentToken = null
            store.saveToken(null)
            user = null
            cart = emptyList()
            store.saveCart(emptyList())
            wishlistProducts = emptyList()
            orders = emptyList()
            addresses = emptyList()
            tickets = emptyList()
            selectedTicket = null
            notifications = emptyList()
            loadHome()
            showToast("Signed out")
        }
    }

    fun updateProfile(name: String, onSuccess: () -> Unit, onError: (String) -> Unit) {
        viewModelScope.launch {
            runCatching { api.updateProfile(ProfileUpdateRequest(name.trim())) }
                .onSuccess { res ->
                    if (res.ok && res.user != null) {
                        user = res.user
                        showToast(res.message ?: "Profile updated")
                        onSuccess()
                    } else {
                        onError(res.error ?: "Could not update profile.")
                    }
                }
                .onFailure { onError("Network error. Please try again.") }
        }
    }

    fun loadAddresses() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingAddresses = true
            runCatching { api.getAddresses() }
                .onSuccess { res ->
                    if (res.ok) {
                        addresses = res.addresses
                        user = user?.copy(addressCount = res.addresses.size)
                    }
                }
            isLoadingAddresses = false
        }
    }

    fun saveAddress(req: AddressSaveRequest, onSuccess: () -> Unit, onError: (String) -> Unit) {
        viewModelScope.launch {
            runCatching { api.saveAddress(req) }
                .onSuccess { res ->
                    if (res.ok) {
                        addresses = res.addresses
                        user = user?.copy(addressCount = res.addresses.size)
                        showToast(res.message ?: "Address saved")
                        onSuccess()
                    } else {
                        onError(res.error ?: "Could not save address.")
                    }
                }
                .onFailure { onError("Network error while saving address.") }
        }
    }

    fun setDefaultAddress(id: Int) {
        viewModelScope.launch {
            runCatching { api.setDefaultAddress(AddressIdRequest(id)) }
                .onSuccess { res ->
                    if (res.ok) {
                        addresses = res.addresses
                        showToast("Default address updated")
                    }
                }
        }
    }

    fun deleteAddress(id: Int) {
        viewModelScope.launch {
            runCatching { api.deleteAddress(AddressIdRequest(id)) }
                .onSuccess { res ->
                    if (res.ok) {
                        addresses = res.addresses
                        user = user?.copy(addressCount = res.addresses.size)
                        showToast("Address removed")
                    }
                }
        }
    }

    fun loadTickets() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingTickets = true
            runCatching { api.getTickets() }
                .onSuccess { res ->
                    if (res.ok) {
                        tickets = res.tickets
                        user = user?.copy(ticketCount = res.tickets.size)
                    }
                }
            isLoadingTickets = false
        }
    }

    fun loadTicketDetail(ticketNumber: String) {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingTicketDetail = true
            selectedTicket = null
            runCatching { api.getTicket(ticketNumber) }
                .onSuccess { res ->
                    if (res.ok && res.ticket != null) {
                        selectedTicket = res.ticket
                    } else {
                        showToast(res.error ?: "Ticket not found.")
                    }
                }
                .onFailure { showToast("Could not load support ticket.") }
            isLoadingTicketDetail = false
        }
    }

    fun replyTicket(
        ticketNumber: String,
        message: String,
        onSuccess: () -> Unit,
        onError: (String) -> Unit,
    ) {
        viewModelScope.launch {
            runCatching { api.replyTicket(TicketReplyRequest(ticketNumber, message.trim())) }
                .onSuccess { res ->
                    if (res.ok && res.ticket != null) {
                        selectedTicket = res.ticket
                        loadTickets()
                        onSuccess()
                    } else {
                        onError(res.error ?: "Could not send reply.")
                    }
                }
                .onFailure { onError("Network error while sending reply.") }
        }
    }

    fun loadWishlist() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingWishlist = true
            runCatching { api.getWishlist() }
                .onSuccess { if (it.ok) wishlistProducts = it.products }
            isLoadingWishlist = false
        }
    }

    fun toggleWishlist(productId: Int) {
        if (user == null) {
            showToast("Sign in to save items to your wishlist.")
            return
        }
        viewModelScope.launch {
            runCatching { api.toggleWishlist(WishlistToggleRequest(productId)) }
                .onSuccess { res ->
                    if (res.ok) {
                        selectedProduct = selectedProduct?.let {
                            if (it.id == productId) it.copy(inWishlist = res.inWishlist) else it
                        }
                        homeProducts = homeProducts.map {
                            if (it.id == productId) it.copy(inWishlist = res.inWishlist) else it
                        }
                        showToast(if (res.inWishlist) "Saved to wishlist" else "Removed from wishlist")
                        loadWishlist()
                    }
                }
        }
    }

    fun loadOrders() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingOrders = true
            runCatching { api.getOrders() }
                .onSuccess { if (it.ok) orders = it.orders }
            isLoadingOrders = false
        }
    }

    fun loadOrderDetail(orderNumber: String) {
        viewModelScope.launch {
            selectedOrder = null
            runCatching { api.getOrder(orderNumber) }
                .onSuccess { if (it.ok) selectedOrder = it.order }
                .onFailure { showToast("Order not found.") }
        }
    }

    fun loadNotifications() {
        if (currentToken.isNullOrBlank()) return
        viewModelScope.launch {
            isLoadingNotifications = true
            runCatching { api.getNotifications() }
                .onSuccess { res ->
                    if (res.ok) {
                        notifications = res.notifications
                        user = user?.copy(unreadNotifications = res.unreadCount)
                    }
                }
            isLoadingNotifications = false
        }
    }

    fun markNotificationRead(id: Int) {
        viewModelScope.launch {
            runCatching { api.markNotificationRead(NotificationReadRequest(id)) }
                .onSuccess { res ->
                    if (res.ok) {
                        notifications = notifications.map { if (it.id == id) it.copy(isRead = true) else it }
                        user = user?.copy(unreadNotifications = res.unreadCount)
                    }
                }
        }
    }

    fun markAllNotificationsRead() {
        viewModelScope.launch {
            runCatching { api.markAllNotificationsRead() }
                .onSuccess { res ->
                    if (res.ok) {
                        notifications = notifications.map { it.copy(isRead = true) }
                        user = user?.copy(unreadNotifications = 0)
                    }
                }
        }
    }

    fun sendContact(
        name: String,
        email: String,
        subject: String,
        message: String,
        orderNumber: String = "",
        onSuccess: (String) -> Unit,
        onError: (String) -> Unit,
    ) {
        viewModelScope.launch {
            runCatching { api.sendContact(ContactRequest(name, email, subject, message, orderNumber.trim())) }
                .onSuccess { res ->
                    if (res.ok) {
                        if (user != null) {
                            loadTickets()
                            refreshMe()
                        }
                        onSuccess(res.message ?: "Message sent!")
                    } else {
                        onError(res.error ?: "Could not send message.")
                    }
                }
                .onFailure { onError("Network error. Please try again.") }
        }
    }
}
