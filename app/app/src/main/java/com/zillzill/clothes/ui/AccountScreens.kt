package com.zillzill.clothes.ui

import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.RectangleShape
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.zillzill.clothes.data.formatInr
import com.zillzill.clothes.ui.theme.*

@Composable
fun WishlistScreen(
    vm: StoreViewModel,
    onLoginClick: () -> Unit,
    onProductClick: (Int) -> Unit,
) {
    LaunchedEffect(vm.user?.id) {
        if (vm.user != null) vm.loadWishlist()
    }
    Column(modifier = Modifier.fillMaxSize().background(CanvasBg).padding(16.dp)) {
        Text("Wishlist", fontFamily = FontFamily.Serif, fontSize = 28.sp, color = Ink)
        Spacer(Modifier.height(16.dp))
        if (vm.user == null) {
            EmptyBox(
                title = "Sign in to view wishlist",
                subtitle = "Keep track of your favorite pieces across web and app.",
                actionLabel = "Sign in",
                onAction = onLoginClick,
            )
            return@Column
        }
        if (vm.isLoadingWishlist) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.wishlistProducts.isEmpty()) {
            EmptyBox("Your wishlist is empty", "Tap the heart icon on any product to save it here.")
        } else {
            LazyVerticalGrid(
                columns = GridCells.Fixed(2),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                verticalArrangement = Arrangement.spacedBy(18.dp),
            ) {
                items(vm.wishlistProducts, key = { it.id }) { p ->
                    Column {
                        ProductCard(product = p, onClick = { onProductClick(p.id) })
                        Spacer(Modifier.height(6.dp))
                        SecondaryButton(
                            text = "REMOVE",
                            onClick = { vm.toggleWishlist(p.id) },
                            modifier = Modifier.fillMaxWidth().height(38.dp),
                        )
                    }
                }
            }
        }
    }
}

@Composable
fun AccountScreen(
    vm: StoreViewModel,
    onLogin: () -> Unit,
    onRegister: () -> Unit,
    onOrders: () -> Unit,
    onWishlist: () -> Unit,
    onNotifications: () -> Unit,
    onContact: () -> Unit,
    onTrackOrder: (String) -> Unit,
) {
    var trackNumber by remember { mutableStateOf("") }
    LazyColumn(
        modifier = Modifier.fillMaxSize().background(CanvasBg),
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
    ) {
        item {
            Text("Account", fontFamily = FontFamily.Serif, fontSize = 28.sp, color = Ink)
        }
        val u = vm.user
        if (u != null) {
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                    Text(u.name, fontWeight = FontWeight.Bold, fontSize = 18.sp, color = Ink)
                    Text(u.email, fontSize = 13.sp, color = Muted)
                }
            }
            item { AccountMenuItem("My orders", "View history & status", onOrders) }
            item { AccountMenuItem("Wishlist", "${u.wishlistCount} saved items", onWishlist) }
            item {
                AccountMenuItem(
                    "Notifications",
                    if (u.unreadNotifications > 0) "${u.unreadNotifications} unread" else "Order & support updates",
                    onNotifications,
                )
            }
            item { AccountMenuItem("Contact & Support", "Get help from our team", onContact) }
            item {
                Spacer(Modifier.height(6.dp))
                SecondaryButton("SIGN OUT", onClick = { vm.logout() }, modifier = Modifier.fillMaxWidth())
            }
        } else {
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                    Text("Welcome to ZillZill Clothes", fontFamily = FontFamily.Serif, fontSize = 20.sp, color = Ink)
                    Spacer(Modifier.height(4.dp))
                    Text("Sign in or create an account to view orders, wishlist, and notifications.", fontSize = 13.sp, color = Muted)
                    Spacer(Modifier.height(14.dp))
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxWidth()) {
                        PrimaryButton("SIGN IN", onClick = onLogin, modifier = Modifier.weight(1f))
                        SecondaryButton("SIGN UP", onClick = onRegister, modifier = Modifier.weight(1f))
                    }
                }
            }
            item { AccountMenuItem("Contact & Support", "Questions about an order or product", onContact) }
        }

        item {
            Spacer(Modifier.height(8.dp))
            Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                Text("TRACK AN ORDER", fontSize = 11.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Muted)
                Spacer(Modifier.height(8.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                    OutlinedTextField(
                        value = trackNumber,
                        onValueChange = { trackNumber = it },
                        placeholder = { Text("ZZ-XXXXXXXXXXXX") },
                        singleLine = true,
                        shape = RectangleShape,
                        modifier = Modifier.weight(1f),
                    )
                    PrimaryButton(
                        text = "TRACK",
                        onClick = { if (trackNumber.isNotBlank()) onTrackOrder(trackNumber.trim()) },
                        modifier = Modifier.height(54.dp),
                    )
                }
            }
        }
    }
}

@Composable
private fun AccountMenuItem(title: String, subtitle: String, onClick: () -> Unit) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .background(Color.White)
            .border(1.dp, Line)
            .clickable(onClick = onClick)
            .padding(16.dp),
        horizontalArrangement = Arrangement.SpaceBetween,
        verticalAlignment = Alignment.CenterVertically,
    ) {
        Column {
            Text(title, fontWeight = FontWeight.Bold, fontSize = 15.sp, color = Ink)
            Text(subtitle, fontSize = 12.sp, color = Muted)
        }
        Text("›", fontSize = 22.sp, color = Muted)
    }
}

@Composable
fun LoginScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
    onSuccess: () -> Unit,
    onGoRegister: () -> Unit,
) {
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var showPw by remember { mutableStateOf(false) }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Sign in", onBack)
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (!errorMsg.isNullOrBlank()) {
                Box(Modifier.fillMaxWidth().background(ErrorBg).border(1.dp, ErrorRed).padding(12.dp)) {
                    Text(errorMsg!!, color = ErrorRed, fontSize = 13.sp)
                }
            }
            OutlinedTextField(
                value = email,
                onValueChange = { email = it },
                label = { Text("Email address") },
                singleLine = true,
                shape = RectangleShape,
                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = password,
                onValueChange = { password = it },
                label = { Text("Password") },
                singleLine = true,
                shape = RectangleShape,
                visualTransformation = if (showPw) VisualTransformation.None else PasswordVisualTransformation(),
                trailingIcon = {
                    IconButton(onClick = { showPw = !showPw }) {
                        Icon(if (showPw) Icons.Outlined.VisibilityOff else Icons.Outlined.Visibility, contentDescription = "Toggle password")
                    }
                },
                modifier = Modifier.fillMaxWidth(),
            )
            PrimaryButton(
                text = if (loading) "SIGNING IN..." else "SIGN IN",
                enabled = !loading,
                onClick = {
                    errorMsg = null
                    loading = true
                    vm.login(
                        email, password,
                        onSuccess = { loading = false; onSuccess() },
                        onError = { err -> loading = false; errorMsg = err },
                    )
                },
                modifier = Modifier.fillMaxWidth(),
            )
            TextButton(onClick = onGoRegister) {
                Text("New here? Create an account", color = Ink, fontWeight = FontWeight.SemiBold)
            }
        }
    }
}

@Composable
fun RegisterScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
    onSuccess: () -> Unit,
) {
    var name by remember { mutableStateOf("") }
    var email by remember { mutableStateOf("") }
    var password by remember { mutableStateOf("") }
    var otp by remember { mutableStateOf("") }
    var otpStep by remember { mutableStateOf(false) }
    var message by remember { mutableStateOf<String?>(null) }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var loading by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar(if (otpStep) "Verify email" else "Create account", onBack)
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (!errorMsg.isNullOrBlank()) {
                Box(Modifier.fillMaxWidth().background(ErrorBg).border(1.dp, ErrorRed).padding(12.dp)) {
                    Text(errorMsg!!, color = ErrorRed, fontSize = 13.sp)
                }
            }
            if (!message.isNullOrBlank()) {
                Box(Modifier.fillMaxWidth().background(SuccessBg).border(1.dp, SuccessGreen).padding(12.dp)) {
                    Text(message!!, color = SuccessGreen, fontSize = 13.sp)
                }
            }

            if (!otpStep) {
                OutlinedTextField(name, { name = it }, label = { Text("Full name") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth())
                OutlinedTextField(email, { email = it }, label = { Text("Email address") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), modifier = Modifier.fillMaxWidth())
                OutlinedTextField(password, { password = it }, label = { Text("Password (12+ characters)") }, singleLine = true, shape = RectangleShape, visualTransformation = PasswordVisualTransformation(), modifier = Modifier.fillMaxWidth())
                PrimaryButton(
                    text = if (loading) "PLEASE WAIT..." else "CREATE ACCOUNT",
                    enabled = !loading,
                    onClick = {
                        errorMsg = null
                        loading = true
                        vm.register(
                            name, email, password,
                            onOtpRequired = { msg -> loading = false; message = msg; otpStep = true },
                            onSuccess = { loading = false; onSuccess() },
                            onError = { err -> loading = false; errorMsg = err },
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            } else {
                OutlinedTextField(
                    value = otp,
                    onValueChange = { if (it.length <= 6) otp = it.filter(Char::isDigit) },
                    label = { Text("6-digit verification code") },
                    singleLine = true,
                    shape = RectangleShape,
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    modifier = Modifier.fillMaxWidth(),
                )
                PrimaryButton(
                    text = if (loading) "VERIFYING..." else "VERIFY & CONTINUE",
                    enabled = !loading,
                    onClick = {
                        errorMsg = null
                        loading = true
                        vm.verifyOtp(
                            email, otp,
                            onSuccess = { loading = false; onSuccess() },
                            onError = { err -> loading = false; errorMsg = err },
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}

@Composable
fun OrdersScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
    onOrderClick: (String) -> Unit,
) {
    LaunchedEffect(Unit) { vm.loadOrders() }
    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("My orders", onBack)
        if (vm.isLoadingOrders) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.orders.isEmpty()) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox("No orders yet", "Orders you place will appear here.")
            }
        } else {
            LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(vm.orders, key = { it.id }) { o ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(Color.White)
                            .border(1.dp, Line)
                            .clickable { onOrderClick(o.orderNumber) }
                            .padding(14.dp),
                    ) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text(o.orderNumber, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                            Text(o.status.uppercase(), fontSize = 11.sp, fontWeight = FontWeight.Bold, color = Accent)
                        }
                        Spacer(Modifier.height(4.dp))
                        Text("${o.itemCount} item(s) · ${formatInr(o.totalPaise)}", fontSize = 13.sp, color = Ink)
                        Text(o.createdAt, fontSize = 11.sp, color = Muted)
                    }
                }
            }
        }
    }
}

@Composable
fun OrderDetailScreen(
    vm: StoreViewModel,
    orderNumber: String,
    onBack: () -> Unit,
) {
    LaunchedEffect(orderNumber) { vm.loadOrderDetail(orderNumber) }
    val o = vm.selectedOrder
    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Order $orderNumber", onBack)
        if (o == null) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
            return@Column
        }
        LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                    Text(o.orderNumber, fontWeight = FontWeight.Bold, fontSize = 16.sp)
                    Text("Status: ${o.status.uppercase()} · Payment: ${o.paymentStatus}", fontSize = 13.sp, color = Accent)
                    Spacer(Modifier.height(8.dp))
                    Text(o.customerName, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                    Text(o.address, fontSize = 13.sp, color = Muted)
                    Text(o.phone, fontSize = 13.sp, color = Muted)
                }
            }
            items(o.items) { it ->
                Row(
                    modifier = Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(14.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                ) {
                    Column(Modifier.weight(1f)) {
                        Text(it.name, fontWeight = FontWeight.Bold, fontSize = 14.sp)
                        Text("Size ${it.size} × ${it.quantity}", fontSize = 12.sp, color = Muted)
                    }
                    Text(formatInr(it.pricePaise * it.quantity), fontWeight = FontWeight.Bold, fontSize = 14.sp)
                }
            }
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Subtotal", color = Muted)
                        Text(formatInr(o.subtotalPaise))
                    }
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Shipping", color = Muted)
                        Text(if (o.shippingPaise == 0) "Free" else formatInr(o.shippingPaise))
                    }
                    HorizontalDivider(Modifier.padding(vertical = 8.dp), color = Line)
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Total", fontWeight = FontWeight.Bold)
                        Text(formatInr(o.totalPaise), fontWeight = FontWeight.Bold)
                    }
                }
            }
        }
    }
}

@Composable
fun NotificationsScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
    onLoginClick: () -> Unit,
    onOrderClick: (String) -> Unit,
) {
    LaunchedEffect(vm.user?.id) {
        if (vm.user != null) vm.loadNotifications()
    }
    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        Row(
            modifier = Modifier.fillMaxWidth().background(Color.White).padding(horizontal = 8.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                IconButton(onClick = onBack) {
                    Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
                }
                Text("Notifications", fontFamily = FontFamily.Serif, fontSize = 22.sp, color = Ink)
            }
            if (vm.user != null && vm.notifications.isNotEmpty()) {
                TextButton(onClick = { vm.markAllNotificationsRead() }) {
                    Text("Mark all read", fontSize = 12.sp, color = Ink, fontWeight = FontWeight.SemiBold)
                }
            }
        }
        HorizontalDivider(color = Line)

        if (vm.user == null) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox("Sign in for notifications", "See order updates and support replies here.", "Sign in", onLoginClick)
            }
        } else if (vm.isLoadingNotifications) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.notifications.isEmpty()) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox("No notifications yet", "We'll notify you when your order status changes.")
            }
        } else {
            LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(vm.notifications, key = { it.id }) { n ->
                    val bg = if (n.isRead) Color.White else Color(0xFFFFF8F0)
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(bg)
                            .border(1.dp, if (n.isRead) Line else Accent)
                            .clickable {
                                vm.markNotificationRead(n.id)
                                if (n.orderNumber.isNotBlank()) onOrderClick(n.orderNumber)
                            }
                            .padding(14.dp),
                    ) {
                        Text(n.title, fontWeight = FontWeight.Bold, fontSize = 14.sp, color = Ink)
                        Spacer(Modifier.height(3.dp))
                        Text(n.message, fontSize = 13.sp, color = Muted)
                        Spacer(Modifier.height(4.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text(n.createdAt, fontSize = 11.sp, color = Muted)
                            if (n.targetLabel.isNotBlank()) {
                                Text(n.targetLabel, fontSize = 11.sp, fontWeight = FontWeight.Bold, color = Accent)
                            }
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun ContactScreen(vm: StoreViewModel, onBack: () -> Unit) {
    var name by remember { mutableStateOf(vm.user?.name ?: "") }
    var email by remember { mutableStateOf(vm.user?.email ?: "") }
    var subject by remember { mutableStateOf("") }
    var message by remember { mutableStateOf("") }
    var status by remember { mutableStateOf<String?>(null) }
    var isErr by remember { mutableStateOf(false) }
    var sending by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Contact & Support", onBack)
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (!status.isNullOrBlank()) {
                Box(
                    Modifier.fillMaxWidth()
                        .background(if (isErr) ErrorBg else SuccessBg)
                        .border(1.dp, if (isErr) ErrorRed else SuccessGreen)
                        .padding(12.dp)
                ) {
                    Text(status!!, color = if (isErr) ErrorRed else SuccessGreen, fontSize = 13.sp)
                }
            }
            OutlinedTextField(name, { name = it }, label = { Text("Full name") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(email, { email = it }, label = { Text("Email address") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), modifier = Modifier.fillMaxWidth())
            OutlinedTextField(subject, { subject = it }, label = { Text("Subject") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth())
            OutlinedTextField(message, { message = it }, label = { Text("How can we help?") }, minLines = 4, shape = RectangleShape, modifier = Modifier.fillMaxWidth())
            PrimaryButton(
                text = if (sending) "SENDING..." else "SEND MESSAGE",
                enabled = !sending,
                onClick = {
                    sending = true
                    status = null
                    vm.sendContact(
                        name, email, subject.ifBlank { "App Support Request" }, message,
                        onSuccess = { msg -> sending = false; isErr = false; status = msg; message = ""; subject = "" },
                        onError = { err -> sending = false; isErr = true; status = err },
                    )
                },
                modifier = Modifier.fillMaxWidth(),
            )
        }
    }
}

@Composable
private fun SimpleTopBar(title: String, onBack: () -> Unit) {
    Column {
        Row(
            modifier = Modifier.fillMaxWidth().background(Color.White).padding(horizontal = 8.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
            }
            Text(title, fontFamily = FontFamily.Serif, fontSize = 22.sp, color = Ink)
        }
        HorizontalDivider(color = Line)
    }
}
