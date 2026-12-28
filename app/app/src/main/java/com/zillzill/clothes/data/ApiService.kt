package com.zillzill.clothes.data

import com.zillzill.clothes.BuildConfig
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.Request
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Query
import java.util.concurrent.TimeUnit
import javax.crypto.Cipher
import javax.crypto.spec.IvParameterSpec
import javax.crypto.spec.SecretKeySpec

interface ZillZillApi {

    @GET("mobile_api.php?action=home")
    suspend fun getHome(): HomeResponse

    @GET("mobile_api.php?action=app_version")
    suspend fun getAppVersion(): AppVersionResponse

    @GET("mobile_api.php?action=products")
    suspend fun getProducts(
        @Query("q") query: String = "",
        @Query("category") categorySlug: String = "",
        @Query("sort") sort: String = "newest",
        @Query("page") page: Int = 1,
    ): ProductsResponse

    @GET("mobile_api.php?action=product")
    suspend fun getProduct(@Query("id") id: Int): ProductDetailResponse

    @POST("mobile_api.php?action=review_submit")
    suspend fun submitReview(@Body body: ReviewSubmitRequest): ReviewSubmitResponse

    @GET("mobile_api.php?action=pincode")
    suspend fun checkPincode(
        @Query("pin") pin: String,
        @Query("subtotal") subtotal: Int = 0,
    ): PincodeResponse

    @POST("mobile_api.php?action=login")
    suspend fun login(@Body body: LoginRequest): AuthResponse

    @POST("mobile_api.php?action=register")
    suspend fun register(@Body body: RegisterRequest): AuthResponse

    @POST("mobile_api.php?action=register_verify")
    suspend fun verifyOtp(@Body body: VerifyOtpRequest): AuthResponse

    @POST("mobile_api.php?action=logout")
    suspend fun logout(): ApiEnvelope

    @GET("mobile_api.php?action=me")
    suspend fun me(): MeResponse

    @POST("mobile_api.php?action=profile_update")
    suspend fun updateProfile(@Body body: ProfileUpdateRequest): MeResponse

    @GET("mobile_api.php?action=addresses")
    suspend fun getAddresses(): AddressesResponse

    @POST("mobile_api.php?action=address_save")
    suspend fun saveAddress(@Body body: AddressSaveRequest): AddressesResponse

    @POST("mobile_api.php?action=address_default")
    suspend fun setDefaultAddress(@Body body: AddressIdRequest): AddressesResponse

    @POST("mobile_api.php?action=address_delete")
    suspend fun deleteAddress(@Body body: AddressIdRequest): AddressesResponse

    @GET("mobile_api.php?action=tickets")
    suspend fun getTickets(): TicketsResponse

    @GET("mobile_api.php?action=ticket")
    suspend fun getTicket(@Query("number") ticketNumber: String): TicketDetailResponse

    @POST("mobile_api.php?action=ticket_reply")
    suspend fun replyTicket(@Body body: TicketReplyRequest): TicketDetailResponse

    @GET("mobile_api.php?action=wishlist")
    suspend fun getWishlist(): ProductsResponse

    @POST("mobile_api.php?action=wishlist_toggle")
    suspend fun toggleWishlist(@Body body: WishlistToggleRequest): WishlistToggleResponse

    @GET("mobile_api.php?action=cart")
    suspend fun getCart(): CartResponse

    @POST("mobile_api.php?action=cart_add")
    suspend fun cartAdd(@Body body: CartItemRequest): CartResponse

    @POST("mobile_api.php?action=cart_update")
    suspend fun cartUpdate(@Body body: CartItemRequest): CartResponse

    @POST("mobile_api.php?action=cart_clear")
    suspend fun cartClear(): CartResponse

    @POST("mobile_api.php?action=cart_sync")
    suspend fun cartSync(@Body body: CartSyncRequest): CartResponse

    @GET("mobile_api.php?action=orders")
    suspend fun getOrders(): OrdersResponse

    @GET("mobile_api.php?action=order")
    suspend fun getOrder(@Query("number") orderNumber: String): OrderDetailResponse

    @POST("mobile_api.php?action=checkout")
    suspend fun checkout(@Body body: CheckoutRequest): CheckoutResponse

    @GET("mobile_api.php?action=notifications")
    suspend fun getNotifications(): NotificationsResponse

    @POST("mobile_api.php?action=notification_read")
    suspend fun markNotificationRead(@Body body: NotificationReadRequest): NotificationsResponse

    @POST("mobile_api.php?action=notifications_read_all")
    suspend fun markAllNotificationsRead(): NotificationsResponse

    @POST("mobile_api.php?action=contact")
    suspend fun sendContact(@Body body: ContactRequest): ContactResponse
}

object InfinityFreeNetwork {
    private const val USER_AGENT =
        "Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Mobile Safari/537.36"

    private val toNumbersRegex = Regex("""toNumbers\(\s*["']([0-9a-fA-F]+)["']\s*\)""")
    private val testCookieRegex = Regex("""__test=[^;]*""")

    @Volatile
    private var testCookie: String? = null

    private fun hexToBytes(hex: String): ByteArray {
        val clean = hex.trim()
        val len = clean.length / 2
        val out = ByteArray(len)
        for (i in 0 until len) {
            out[i] = clean.substring(i * 2, i * 2 + 2).toInt(16).toByte()
        }
        return out
    }

    private fun solveChallenge(html: String): String? {
        if (!html.contains("__test") || !html.contains("toNumbers")) return null
        val matches = toNumbersRegex.findAll(html).map { it.groupValues[1] }.toList()
        if (matches.size < 3) return null
        return runCatching {
            val key = hexToBytes(matches[0])
            val iv = hexToBytes(matches[1])
            val cipherBytes = hexToBytes(matches[2])
            val cipher = Cipher.getInstance("AES/CBC/NoPadding")
            cipher.init(Cipher.DECRYPT_MODE, SecretKeySpec(key, "AES"), IvParameterSpec(iv))
            val plain = cipher.doFinal(cipherBytes)
            plain.joinToString("") { "%02x".format(it) }
        }.getOrNull()
    }

    private fun applyHeaders(request: Request, cookie: String?): Request {
        val builder = request.newBuilder()
            .header("User-Agent", USER_AGENT)
        if (!cookie.isNullOrBlank()) {
            val existing = request.header("Cookie")
            val merged = when {
                existing.isNullOrBlank() -> "__test=$cookie"
                existing.contains("__test=") -> existing.replace(testCookieRegex, "__test=$cookie")
                else -> "$existing; __test=$cookie"
            }
            builder.header("Cookie", merged)
        }
        return builder.build()
    }

    val challengeInterceptor = Interceptor { chain ->
        val original = chain.request()
        val firstReq = applyHeaders(original, testCookie)
        val response = chain.proceed(firstReq)

        val contentType = response.header("Content-Type").orEmpty().lowercase()
        val maybeHtmlChallenge = contentType.contains("text/html") ||
            (!contentType.contains("json") && !contentType.contains("image") && response.code == 200)

        if (maybeHtmlChallenge) {
            val peeked = runCatching { response.peekBody(32_768).string() }.getOrNull().orEmpty()
            val solved = solveChallenge(peeked)
            if (!solved.isNullOrBlank()) {
                testCookie = solved
                response.close()
                val retryReq = applyHeaders(original, solved)
                return@Interceptor chain.proceed(retryReq)
            }
        }
        response
    }

    val sharedImageClient: OkHttpClient by lazy {
        OkHttpClient.Builder()
            .addInterceptor(challengeInterceptor)
            .connectTimeout(15, TimeUnit.SECONDS)
            .readTimeout(20, TimeUnit.SECONDS)
            .build()
    }
}

class ApiClient(private val tokenProvider: () -> String?) {

    private val authInterceptor = Interceptor { chain ->
        val builder = chain.request().newBuilder()
            .header("Accept", "application/json")
        val token = tokenProvider()
        if (!token.isNullOrBlank()) {
            builder.header("Authorization", "Bearer $token")
        }
        chain.proceed(builder.build())
    }

    private val okHttp = InfinityFreeNetwork.sharedImageClient.newBuilder()
        .addInterceptor(authInterceptor)
        .build()

    val api: ZillZillApi = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .client(okHttp)
        .addConverterFactory(GsonConverterFactory.create())
        .build()
        .create(ZillZillApi::class.java)
}
