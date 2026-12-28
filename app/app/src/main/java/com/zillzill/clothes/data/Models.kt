package com.zillzill.clothes.data

import java.text.NumberFormat
import java.util.Locale

fun formatInr(paise: Int): String {
    val rupees = paise / 100.0
    val nf = NumberFormat.getCurrencyInstance(Locale("en", "IN"))
    return nf.format(rupees)
}

data class ApiEnvelope(
    val ok: Boolean = false,
    val error: String? = null,
    val message: String? = null,
)

data class LoyaltyDto(
    val points: Int = 0,
    val spentPaise: Int = 0,
    val orders: Int = 0,
    val tier: String = "Bronze",
    val refCode: String = "",
)

data class UserProfile(
    val id: Int = 0,
    val name: String = "",
    val email: String = "",
    val phone: String = "",
    val role: String = "customer",
    val unreadNotifications: Int = 0,
    val wishlistCount: Int = 0,
    val orderCount: Int = 0,
    val addressCount: Int = 0,
    val ticketCount: Int = 0,
    val loyalty: LoyaltyDto? = null,
)

data class AddressDto(
    val id: Int = 0,
    val label: String = "Home",
    val recipient: String = "",
    val phone: String = "",
    val address: String = "",
    val city: String = "",
    val region: String = "",
    val pin: String = "",
    val isDefault: Boolean = false,
)

data class AddressesResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val message: String? = null,
    val addresses: List<AddressDto> = emptyList(),
)

data class AddressSaveRequest(
    val id: Int = 0,
    val label: String = "Home",
    val recipient: String,
    val phone: String,
    val address: String,
    val city: String,
    val region: String = "",
    val pin: String,
    val isDefault: Boolean = false,
)

data class AddressIdRequest(val id: Int)

data class TicketSummaryDto(
    val id: Int = 0,
    val ticketNumber: String = "",
    val orderNumber: String = "",
    val subject: String = "",
    val status: String = "open",
    val statusLabel: String = "Open",
    val replyCount: Int = 0,
    val createdAt: String = "",
    val updatedAt: String = "",
)

data class TicketReplyDto(
    val id: Int = 0,
    val senderType: String = "customer",
    val senderName: String = "",
    val message: String = "",
    val createdAt: String = "",
)

data class TicketDetailDto(
    val id: Int = 0,
    val ticketNumber: String = "",
    val orderNumber: String = "",
    val subject: String = "",
    val status: String = "open",
    val statusLabel: String = "Open",
    val createdAt: String = "",
    val updatedAt: String = "",
    val replies: List<TicketReplyDto> = emptyList(),
)

data class TicketsResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val tickets: List<TicketSummaryDto> = emptyList(),
)

data class TicketDetailResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val ticket: TicketDetailDto? = null,
)

data class TicketReplyRequest(
    val number: String,
    val message: String,
)

data class ProfileUpdateRequest(val name: String)

data class CategoryDto(
    val id: Int = 0,
    val name: String = "",
    val slug: String = "",
    val parentId: Int? = null,
    val image: String = "",
    val subcategories: List<CategoryDto> = emptyList(),
)

data class ProductSummary(
    val id: Int = 0,
    val name: String = "",
    val sku: String = "",
    val categoryId: Int = 0,
    val color: String = "",
    val image: String = "",
    val pricePaise: Int = 0,
    val comparePaise: Int = 0,
    val discountPercent: Int = 0,
    val stock: Int = 0,
    val sizes: List<String> = emptyList(),
    val ratingAvg: Float = 0f,
    val ratingCount: Int = 0,
    val inWishlist: Boolean = false,
)

data class SizeStockDto(
    val size: String = "",
    val available: Int = 0,
)

data class ReviewDto(
    val id: Int = 0,
    val userName: String = "",
    val rating: Int = 5,
    val title: String = "",
    val body: String = "",
    val verified: Boolean = false,
    val createdAt: String = "",
)

data class RatingBreakdownDto(
    val star: Int = 5,
    val count: Int = 0,
)

data class ReviewSubmitRequest(
    val productId: Int,
    val rating: Int,
    val name: String,
    val email: String,
    val title: String,
    val body: String,
)

data class ReviewSubmitResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val message: String? = null,
    val verified: Boolean = false,
)

data class ProductDetailDto(
    val id: Int = 0,
    val name: String = "",
    val sku: String = "",
    val categoryId: Int = 0,
    val color: String = "",
    val image: String = "",
    val pricePaise: Int = 0,
    val comparePaise: Int = 0,
    val discountPercent: Int = 0,
    val stock: Int = 0,
    val sizes: List<String> = emptyList(),
    val ratingAvg: Float = 0f,
    val ratingCount: Int = 0,
    val inWishlist: Boolean = false,
    val description: String = "",
    val gallery: List<String> = emptyList(),
    val sizeStock: List<SizeStockDto> = emptyList(),
    val ratingBreakdown: List<RatingBreakdownDto> = emptyList(),
    val reviews: List<ReviewDto> = emptyList(),
    val completeTheLook: List<ProductSummary> = emptyList(),
    val completeTheLookTotalPaise: Int = 0,
    val related: List<ProductSummary> = emptyList(),
)

data class AppUpdateDto(
    val versionCode: Int = 0,
    val versionName: String = "",
    val downloadUrl: String = "",
    val releaseNotes: String = "",
    val forceUpdate: Boolean = false,
)

data class AppVersionResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val appUpdate: AppUpdateDto? = null,
)

data class HomeResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val categories: List<CategoryDto> = emptyList(),
    val products: List<ProductSummary> = emptyList(),
    val user: UserProfile? = null,
    val cart: List<CartItem>? = null,
    val whatsappPhone: String = "",
    val shippingPaise: Int = 9900,
    val freeShippingPaise: Int = 199900,
    val appUpdate: AppUpdateDto? = null,
)

data class ProductsResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val products: List<ProductSummary> = emptyList(),
    val category: CategoryDto? = null,
    val subcategories: List<CategoryDto> = emptyList(),
    val didYouMean: String = "",
    val page: Int = 1,
)

data class ProductDetailResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val product: ProductDetailDto? = null,
)

data class AuthResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val message: String? = null,
    val token: String? = null,
    val user: UserProfile? = null,
    val requiresOtp: Boolean = false,
    val email: String? = null,
)

data class MeResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val message: String? = null,
    val user: UserProfile? = null,
)

data class WishlistToggleResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val inWishlist: Boolean = false,
)

data class PincodeResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val pincode: String? = null,
    val eta: String? = null,
    val shipping: String? = null,
    val codAvailable: Boolean = true,
)

data class OrderSummaryDto(
    val id: Int = 0,
    val orderNumber: String = "",
    val status: String = "",
    val paymentStatus: String = "unpaid",
    val paymentMethod: String = "cod",
    val paymentMethodLabel: String = "Cash on Delivery",
    val subtotalPaise: Int = 0,
    val shippingPaise: Int = 0,
    val totalPaise: Int = 0,
    val itemCount: Int = 0,
    val createdAt: String = "",
)

data class OrderItemDto(
    val productId: Int = 0,
    val name: String = "",
    val sku: String = "",
    val size: String = "",
    val quantity: Int = 1,
    val pricePaise: Int = 0,
)

data class OrderDetailDto(
    val id: Int = 0,
    val orderNumber: String = "",
    val status: String = "",
    val paymentStatus: String = "unpaid",
    val paymentMethod: String = "cod",
    val paymentMethodLabel: String = "Cash on Delivery",
    val customerName: String = "",
    val email: String = "",
    val phone: String = "",
    val address: String = "",
    val subtotalPaise: Int = 0,
    val shippingPaise: Int = 0,
    val totalPaise: Int = 0,
    val createdAt: String = "",
    val items: List<OrderItemDto> = emptyList(),
)

data class OrdersResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val orders: List<OrderSummaryDto> = emptyList(),
)

data class OrderDetailResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val order: OrderDetailDto? = null,
)

data class CheckoutResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val orderNumber: String? = null,
    val subtotalPaise: Int = 0,
    val shippingPaise: Int = 0,
    val totalPaise: Int = 0,
    val paymentMethod: String = "cod",
    val paymentMethodLabel: String = "Cash on Delivery",
)

data class NotificationDto(
    val id: Int = 0,
    val title: String = "",
    val message: String = "",
    val isRead: Boolean = false,
    val createdAt: String = "",
    val targetLabel: String = "",
    val orderNumber: String = "",
)

data class NotificationsResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val notifications: List<NotificationDto> = emptyList(),
    val unreadCount: Int = 0,
)

data class ContactResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val ticketNumber: String? = null,
    val message: String? = null,
)

data class CartItem(
    val productId: Int,
    val name: String,
    val color: String,
    val image: String,
    val size: String,
    val pricePaise: Int,
    val quantity: Int = 1,
    val maxStock: Int = 10,
)

data class CheckoutItemPayload(
    val productId: Int,
    val size: String,
    val quantity: Int,
)

data class CheckoutRequest(
    val name: String,
    val email: String,
    val phone: String,
    val address: String,
    val city: String,
    val state: String,
    val pin: String,
    val items: List<CheckoutItemPayload>,
    val isBuyNow: Boolean = false,
    val paymentMethod: String = "cod",
)

data class CartResponse(
    val ok: Boolean = false,
    val error: String? = null,
    val items: List<CartItem> = emptyList(),
)

data class CartItemRequest(
    val productId: Int,
    val size: String,
    val quantity: Int = 1,
)

data class CartSyncRequest(
    val items: List<CheckoutItemPayload>,
)

data class LoginRequest(val email: String, val password: String, val device: String = "ZillZill Android")
data class RegisterRequest(val name: String, val email: String, val password: String, val device: String = "ZillZill Android")
data class VerifyOtpRequest(val email: String, val otp: String, val device: String = "ZillZill Android")
data class WishlistToggleRequest(val productId: Int)
data class NotificationReadRequest(val id: Int)
data class ContactRequest(
    val name: String,
    val email: String,
    val subject: String,
    val message: String,
    val orderNumber: String = "",
)
