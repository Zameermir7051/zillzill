package com.zillzill.clothes

import android.net.Uri
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.compose.foundation.layout.*
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavType
import androidx.navigation.compose.*
import androidx.navigation.navArgument
import coil.Coil
import coil.ImageLoader
import coil.decode.SvgDecoder
import com.zillzill.clothes.data.InfinityFreeNetwork
import com.zillzill.clothes.ui.*
import com.zillzill.clothes.ui.theme.*

class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        Coil.setImageLoader(
            ImageLoader.Builder(applicationContext)
                .okHttpClient(InfinityFreeNetwork.sharedImageClient)
                .components {
                    add(SvgDecoder.Factory())
                }
                .crossfade(true)
                .build()
        )
        setContent {
            ZillZillTheme {
                ZillZillApp()
            }
        }
    }
}

@Composable
private fun ZillZillApp(vm: StoreViewModel = viewModel()) {
    val navController = rememberNavController()
    val snackbarHostState = remember { SnackbarHostState() }
    val backStack by navController.currentBackStackEntryAsState()
    val currentRoute = backStack?.destination?.route ?: "home"

    LaunchedEffect(vm.toastMessage) {
        val msg = vm.toastMessage
        if (!msg.isNullOrBlank()) {
            snackbarHostState.showSnackbar(msg)
            vm.clearToast()
        }
    }

    val showChrome = currentRoute in setOf("home", "shop", "wishlist", "cart", "account")

    Scaffold(
        containerColor = CanvasBg,
        snackbarHost = { SnackbarHost(snackbarHostState) },
        topBar = {
            if (showChrome) {
                BrandTopBar(
                    cartCount = vm.cartCount,
                    unreadCount = vm.user?.unreadNotifications ?: 0,
                    onSearchClick = { navController.navigate("shop") },
                    onNotificationsClick = { navController.navigate("notifications") },
                    onBagClick = { navController.navigate("cart") },
                )
            }
        },
        bottomBar = {
            if (showChrome) {
                NavigationBar(containerColor = Color.White, tonalElevation = 0.dp) {
                    NavigationBarItem(
                        selected = currentRoute == "home",
                        onClick = { navController.navigate("home") { popUpTo("home") { inclusive = true } } },
                        icon = { Icon(Icons.Outlined.Home, contentDescription = "Home") },
                        label = { Text("Home", fontSize = 11.sp) },
                        colors = navItemColors(),
                    )
                    NavigationBarItem(
                        selected = currentRoute == "shop",
                        onClick = { navController.navigate("shop") { launchSingleTop = true } },
                        icon = { Icon(Icons.Outlined.GridView, contentDescription = "Shop") },
                        label = { Text("Shop", fontSize = 11.sp) },
                        colors = navItemColors(),
                    )
                    NavigationBarItem(
                        selected = currentRoute == "wishlist",
                        onClick = { navController.navigate("wishlist") { launchSingleTop = true } },
                        icon = { Icon(Icons.Outlined.FavoriteBorder, contentDescription = "Wishlist") },
                        label = { Text("Wishlist", fontSize = 11.sp) },
                        colors = navItemColors(),
                    )
                    NavigationBarItem(
                        selected = currentRoute == "cart",
                        onClick = { navController.navigate("cart") { launchSingleTop = true } },
                        icon = {
                            BadgedBox(
                                badge = {
                                    if (vm.cartCount > 0) {
                                        Badge(containerColor = Accent) { Text("${vm.cartCount}", color = Color.White) }
                                    }
                                }
                            ) {
                                Icon(Icons.Outlined.ShoppingBag, contentDescription = "Bag")
                            }
                        },
                        label = { Text("Bag", fontSize = 11.sp) },
                        colors = navItemColors(),
                    )
                    NavigationBarItem(
                        selected = currentRoute == "account",
                        onClick = { navController.navigate("account") { launchSingleTop = true } },
                        icon = { Icon(Icons.Outlined.PersonOutline, contentDescription = "Account") },
                        label = { Text("Account", fontSize = 11.sp) },
                        colors = navItemColors(),
                    )
                }
            }
        },
    ) { padding ->
        NavHost(
            navController = navController,
            startDestination = "home",
            modifier = Modifier.fillMaxSize().padding(padding),
        ) {
            composable("home") {
                HomeScreen(
                    vm = vm,
                    onCategoryClick = { slug, name ->
                        navController.navigate("category/${Uri.encode(slug)}/${Uri.encode(name)}")
                    },
                    onProductClick = { id -> navController.navigate("product/$id") },
                )
            }
            composable("shop") {
                ShopScreen(
                    vm = vm,
                    onCategoryClick = { slug, name ->
                        navController.navigate("category/${Uri.encode(slug)}/${Uri.encode(name)}")
                    },
                    onProductClick = { id -> navController.navigate("product/$id") },
                )
            }
            composable(
                route = "category/{slug}/{name}",
                arguments = listOf(
                    navArgument("slug") { type = NavType.StringType },
                    navArgument("name") { type = NavType.StringType },
                ),
            ) { entry ->
                val slug = entry.arguments?.getString("slug") ?: ""
                val name = entry.arguments?.getString("name") ?: ""
                ShopScreen(
                    vm = vm,
                    initialCategorySlug = slug,
                    initialCategoryName = name,
                    onBack = { navController.popBackStack() },
                    onCategoryClick = { s, n ->
                        navController.navigate("category/${Uri.encode(s)}/${Uri.encode(n)}")
                    },
                    onProductClick = { id -> navController.navigate("product/$id") },
                )
            }
            composable(
                route = "product/{id}",
                arguments = listOf(navArgument("id") { type = NavType.IntType }),
            ) { entry ->
                val id = entry.arguments?.getInt("id") ?: 0
                ProductDetailScreen(
                    vm = vm,
                    productId = id,
                    onBack = { navController.popBackStack() },
                    onProductClick = { pid -> navController.navigate("product/$pid") },
                    onBuyNow = { navController.navigate("checkout_buy_now") },
                )
            }
            composable("cart") {
                CartScreen(
                    vm = vm,
                    onContinueShopping = { navController.navigate("shop") },
                    onCheckout = { navController.navigate("checkout") },
                )
            }
            composable("checkout") {
                CheckoutScreen(
                    vm = vm,
                    isBuyNow = false,
                    onBack = { navController.popBackStack() },
                    onOrderPlaced = { num ->
                        vm.showToast("Order placed: $num")
                        navController.navigate("order/${Uri.encode(num)}") {
                            popUpTo("home")
                        }
                    },
                )
            }
            composable("checkout_buy_now") {
                CheckoutScreen(
                    vm = vm,
                    isBuyNow = true,
                    onBack = { navController.popBackStack() },
                    onOrderPlaced = { num ->
                        vm.showToast("Order placed: $num")
                        navController.navigate("order/${Uri.encode(num)}") {
                            popUpTo("home")
                        }
                    },
                )
            }
            composable("wishlist") {
                WishlistScreen(
                    vm = vm,
                    onLoginClick = { navController.navigate("login") },
                    onProductClick = { id -> navController.navigate("product/$id") },
                )
            }
            composable("account") {
                AccountScreen(
                    vm = vm,
                    onLogin = { navController.navigate("login") },
                    onRegister = { navController.navigate("register") },
                    onOrders = { navController.navigate("orders") },
                    onAddresses = { navController.navigate("addresses") },
                    onWishlist = { navController.navigate("wishlist") },
                    onTickets = { navController.navigate("tickets") },
                    onNotifications = { navController.navigate("notifications") },
                    onEditProfile = { navController.navigate("edit_profile") },
                    onContact = { navController.navigate("contact") },
                    onTrackOrder = { num -> navController.navigate("order/${Uri.encode(num)}") },
                )
            }
            composable("edit_profile") {
                EditProfileScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                )
            }
            composable("addresses") {
                AddressesScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                )
            }
            composable("tickets") {
                TicketsScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                    onNewTicket = { navController.navigate("contact") },
                    onTicketClick = { num -> navController.navigate("ticket/${Uri.encode(num)}") },
                )
            }
            composable(
                route = "ticket/{number}",
                arguments = listOf(navArgument("number") { type = NavType.StringType }),
            ) { entry ->
                val num = entry.arguments?.getString("number") ?: ""
                TicketDetailScreen(
                    vm = vm,
                    ticketNumber = num,
                    onBack = { navController.popBackStack() },
                )
            }
            composable("login") {
                LoginScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                    onSuccess = { navController.popBackStack() },
                    onGoRegister = { navController.navigate("register") },
                )
            }
            composable("register") {
                RegisterScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                    onSuccess = {
                        navController.navigate("account") {
                            popUpTo("home")
                        }
                    },
                )
            }
            composable("orders") {
                OrdersScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                    onOrderClick = { num -> navController.navigate("order/${Uri.encode(num)}") },
                )
            }
            composable(
                route = "order/{number}",
                arguments = listOf(navArgument("number") { type = NavType.StringType }),
            ) { entry ->
                val num = entry.arguments?.getString("number") ?: ""
                OrderDetailScreen(
                    vm = vm,
                    orderNumber = num,
                    onBack = { navController.popBackStack() },
                )
            }
            composable("notifications") {
                NotificationsScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                    onLoginClick = { navController.navigate("login") },
                    onOrderClick = { num -> navController.navigate("order/${Uri.encode(num)}") },
                )
            }
            composable("contact") {
                ContactScreen(
                    vm = vm,
                    onBack = { navController.popBackStack() },
                )
            }
        }
    }

    val upd = vm.availableUpdate
    if (upd != null && (!vm.updateDismissed || upd.forceUpdate)) {
        val context = LocalContext.current
        val hasDownloaded = vm.downloadedApkFile?.exists() == true
        AlertDialog(
            onDismissRequest = { if (!upd.forceUpdate && !vm.isDownloadingUpdate) vm.dismissUpdate() },
            containerColor = Color.White,
            title = {
                Text(
                    text = "Update available (v${upd.versionName})",
                    fontFamily = FontFamily.Serif,
                    fontSize = 20.sp,
                    color = Ink,
                )
            },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text(
                        text = upd.releaseNotes.ifBlank {
                            "A newer version of ZillZill Clothes is ready to install."
                        },
                        fontSize = 14.sp,
                        color = Ink,
                    )
                    if (vm.isDownloadingUpdate) {
                        val pct = (vm.updateDownloadProgress * 100).toInt()
                        if (vm.updateDownloadProgress > 0f) {
                            LinearProgressIndicator(
                                progress = { vm.updateDownloadProgress },
                                modifier = Modifier.fillMaxWidth(),
                                color = Ink,
                                trackColor = Line,
                            )
                            Text("Downloading update… $pct%", fontSize = 12.sp, color = Muted)
                        } else {
                            LinearProgressIndicator(
                                modifier = Modifier.fillMaxWidth(),
                                color = Ink,
                                trackColor = Line,
                            )
                            Text("Downloading update…", fontSize = 12.sp, color = Muted)
                        }
                    } else if (hasDownloaded) {
                        Text(
                            "Download complete. Tap Install Now to update.",
                            fontSize = 12.sp,
                            color = Accent,
                            fontWeight = FontWeight.SemiBold,
                        )
                    }
                    val err = vm.updateError
                    if (!err.isNullOrBlank()) {
                        Text(err, fontSize = 12.sp, color = Color(0xFFB3261E))
                    }
                }
            },
            confirmButton = {
                Button(
                    onClick = {
                        if (hasDownloaded) {
                            vm.installDownloadedApk(context)
                        } else {
                            vm.downloadAndInstallUpdate(context)
                        }
                    },
                    enabled = !vm.isDownloadingUpdate,
                    colors = ButtonDefaults.buttonColors(containerColor = Ink, contentColor = Color.White),
                ) {
                    Text(
                        when {
                            vm.isDownloadingUpdate -> "DOWNLOADING…"
                            hasDownloaded -> "INSTALL NOW"
                            else -> "UPDATE NOW"
                        }
                    )
                }
            },
            dismissButton = {
                if (!upd.forceUpdate) {
                    TextButton(
                        onClick = { vm.dismissUpdate() },
                        enabled = !vm.isDownloadingUpdate,
                    ) {
                        Text("LATER", color = Muted)
                    }
                }
            },
        )
    }
}

@Composable
private fun navItemColors() = NavigationBarItemDefaults.colors(
    selectedIconColor = Ink,
    selectedTextColor = Ink,
    unselectedIconColor = Muted,
    unselectedTextColor = Muted,
    indicatorColor = Cream,
)
