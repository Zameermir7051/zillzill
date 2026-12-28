package com.zillzill.clothes.data

import com.zillzill.clothes.BuildConfig
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Query
import java.util.concurrent.TimeUnit

interface ZillZillApi {

    @GET("mobile_api.php?action=home")
    suspend fun getHome(): HomeResponse

    @GET("mobile_api.php?action=products")
    suspend fun getProducts(
        @Query("q") query: String = "",
        @Query("category") categorySlug: String = "",
        @Query("sort") sort: String = "newest",
        @Query("page") page: Int = 1,
    ): ProductsResponse

    @GET("mobile_api.php?action=product")
    suspend fun getProduct(@Query("id") id: Int): ProductDetailResponse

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

    @GET("mobile_api.php?action=wishlist")
    suspend fun getWishlist(): ProductsResponse

    @POST("mobile_api.php?action=wishlist_toggle")
    suspend fun toggleWishlist(@Body body: WishlistToggleRequest): WishlistToggleResponse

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

    private val okHttp = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .connectTimeout(15, TimeUnit.SECONDS)
        .readTimeout(20, TimeUnit.SECONDS)
        .build()

    val api: ZillZillApi = Retrofit.Builder()
        .baseUrl(BuildConfig.API_BASE_URL)
        .client(okHttp)
        .addConverterFactory(GsonConverterFactory.create())
        .build()
        .create(ZillZillApi::class.java)
}
