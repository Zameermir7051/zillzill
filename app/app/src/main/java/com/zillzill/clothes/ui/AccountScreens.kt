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
import com.zillzill.clothes.BuildConfig
import com.zillzill.clothes.data.AddressDto
import com.zillzill.clothes.data.AddressSaveRequest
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
    onAddresses: () -> Unit,
    onWishlist: () -> Unit,
    onTickets: () -> Unit,
    onNotifications: () -> Unit,
    onEditProfile: () -> Unit,
    onContact: () -> Unit,
    onTrackOrder: (String) -> Unit,
) {
    LaunchedEffect(vm.user?.id) {
        if (vm.user != null) {
            vm.refreshMe()
            vm.loadOrders()
        }
    }

    var trackNumber by remember { mutableStateOf("") }
    var showOrderPicker by remember { mutableStateOf(false) }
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
                Row(
                    modifier = Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Column(Modifier.weight(1f)) {
                        Text(u.name, fontWeight = FontWeight.Bold, fontSize = 18.sp, color = Ink)
                        Text(u.email, fontSize = 13.sp, color = Muted)
                    }
                    TextButton(onClick = onEditProfile) {
                        Text("EDIT", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = Accent)
                    }
                }
            }
            val loyalty = u.loyalty
            if (loyalty != null) {
                item {
                    Column(
                        modifier = Modifier.fillMaxWidth().background(Ink).padding(16.dp),
                    ) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            Text(
                                "ZILLZILL REWARDS",
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                                letterSpacing = 1.4.sp,
                                color = Color(0xFFD9C3A3),
                            )
                            Box(
                                modifier = Modifier
                                    .border(1.dp, Color(0xFFD9C3A3))
                                    .padding(horizontal = 8.dp, vertical = 2.dp),
                            ) {
                                Text(
                                    loyalty.tier.uppercase(),
                                    fontSize = 10.sp,
                                    fontWeight = FontWeight.Bold,
                                    letterSpacing = 1.sp,
                                    color = Color.White,
                                )
                            }
                        }
                        Spacer(Modifier.height(8.dp))
                        Text(
                            "${loyalty.points} pts",
                            fontFamily = FontFamily.Serif,
                            fontSize = 26.sp,
                            color = Color.White,
                        )
                        Spacer(Modifier.height(4.dp))
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                        ) {
                            Text(
                                "${loyalty.orders} order(s) · ${formatInr(loyalty.spentPaise)} spent",
                                fontSize = 12.sp,
                                color = Color(0xFFD9C3A3),
                            )
                            if (loyalty.refCode.isNotBlank()) {
                                Text(
                                    "Code: ${loyalty.refCode}",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = Color.White,
                                )
                            }
                        }
                    }
                }
            }
            item {
                AccountMenuItem(
                    "My orders",
                    if (u.orderCount > 0) "${u.orderCount} order(s) · View history & status" else "View history & status",
                    onOrders,
                )
            }
            item {
                AccountMenuItem(
                    "Saved addresses",
                    if (u.addressCount > 0) "${u.addressCount} saved address(es)" else "Add or manage delivery addresses",
                    onAddresses,
                )
            }
            item { AccountMenuItem("Wishlist", "${u.wishlistCount} saved items", onWishlist) }
            item {
                AccountMenuItem(
                    "Support tickets",
                    if (u.ticketCount > 0) "${u.ticketCount} ticket(s) · View replies" else "View your support requests",
                    onTickets,
                )
            }
            item {
                AccountMenuItem(
                    "Notifications",
                    if (u.unreadNotifications > 0) "${u.unreadNotifications} unread" else "Order & support updates",
                    onNotifications,
                )
            }
            item { AccountMenuItem("Contact & Support", "Open a new support ticket", onContact) }
            item {
                Spacer(Modifier.height(6.dp))
                SecondaryButton("SIGN OUT", onClick = { vm.logout() }, modifier = Modifier.fillMaxWidth())
            }
        } else {
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                    Text("Welcome to ZillZill Clothes", fontFamily = FontFamily.Serif, fontSize = 20.sp, color = Ink)
                    Spacer(Modifier.height(4.dp))
                    Text("Sign in or create an account to view orders, saved addresses, rewards, wishlist, and support tickets.", fontSize = 13.sp, color = Muted)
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
            val hasOrders = vm.user != null && vm.orders.isNotEmpty()
            Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically,
                ) {
                    Text("TRACK AN ORDER", fontSize = 11.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Muted)
                    if (hasOrders) {
                        Text(
                            text = "SELECT ORDER (${vm.orders.size})",
                            fontSize = 11.sp,
                            fontWeight = FontWeight.Bold,
                            letterSpacing = 0.6.sp,
                            color = Accent,
                            modifier = Modifier.clickable { showOrderPicker = !showOrderPicker },
                        )
                    }
                }
                Spacer(Modifier.height(8.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                    Box(modifier = Modifier.weight(1f)) {
                        OutlinedTextField(
                            value = trackNumber,
                            onValueChange = { trackNumber = it },
                            placeholder = { Text("ZZ-XXXXXXXXXXXX") },
                            singleLine = true,
                            shape = RectangleShape,
                            trailingIcon = if (hasOrders) {
                                {
                                    IconButton(onClick = { showOrderPicker = !showOrderPicker }) {
                                        Icon(
                                            imageVector = if (showOrderPicker) Icons.Outlined.KeyboardArrowUp else Icons.Outlined.KeyboardArrowDown,
                                            contentDescription = "Select an order",
                                            tint = Ink,
                                        )
                                    }
                                }
                            } else null,
                            modifier = Modifier.fillMaxWidth(),
                        )
                        if (hasOrders) {
                            DropdownMenu(
                                expanded = showOrderPicker,
                                onDismissRequest = { showOrderPicker = false },
                                modifier = Modifier.background(Color.White).border(1.dp, Line),
                            ) {
                                vm.orders.forEach { order ->
                                    val statusLabel = order.status
                                        .replace('_', ' ')
                                        .replaceFirstChar { if (it.isLowerCase()) it.titlecase() else it.toString() }
                                    val datePart = order.createdAt.take(10)
                                    DropdownMenuItem(
                                        text = {
                                            Column {
                                                Text(
                                                    text = order.orderNumber,
                                                    fontSize = 13.sp,
                                                    fontWeight = FontWeight.Bold,
                                                    color = Ink,
                                                )
                                                Text(
                                                    text = buildString {
                                                        append(statusLabel)
                                                        append(" · ")
                                                        append(formatInr(order.totalPaise))
                                                        if (datePart.isNotBlank()) {
                                                            append(" · ")
                                                            append(datePart)
                                                        }
                                                    },
                                                    fontSize = 11.sp,
                                                    color = Muted,
                                                )
                                            }
                                        },
                                        onClick = {
                                            trackNumber = order.orderNumber
                                            showOrderPicker = false
                                        },
                                    )
                                }
                            }
                        }
                    }
                    PrimaryButton(
                        text = "TRACK",
                        onClick = { if (trackNumber.isNotBlank()) onTrackOrder(trackNumber.trim()) },
                        modifier = Modifier.height(54.dp),
                    )
                }
            }
        }

        item {
            val upd = vm.availableUpdate
            AccountMenuItem(
                title = "App updates",
                subtitle = when {
                    vm.isCheckingUpdate -> "Checking for updates..."
                    upd != null -> "Update available: v${upd.versionName} (installed v${BuildConfig.VERSION_NAME})"
                    else -> "Installed v${BuildConfig.VERSION_NAME} · Tap to check"
                },
                onClick = { vm.checkForUpdates(manual = true) },
            )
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
        Column(Modifier.weight(1f)) {
            Text(title, fontWeight = FontWeight.Bold, fontSize = 15.sp, color = Ink)
            Text(subtitle, fontSize = 12.sp, color = Muted)
        }
        Text("›", fontSize = 22.sp, color = Muted)
    }
}

@Composable
fun EditProfileScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
) {
    val u = vm.user
    var name by remember(u?.id) { mutableStateOf(u?.name ?: "") }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var saving by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Edit profile", onBack)
        Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (!errorMsg.isNullOrBlank()) {
                Box(Modifier.fillMaxWidth().background(ErrorBg).border(1.dp, ErrorRed).padding(12.dp)) {
                    Text(errorMsg!!, color = ErrorRed, fontSize = 13.sp)
                }
            }
            OutlinedTextField(
                value = u?.email ?: "",
                onValueChange = {},
                enabled = false,
                label = { Text("Email address") },
                singleLine = true,
                shape = RectangleShape,
                modifier = Modifier.fillMaxWidth(),
            )
            OutlinedTextField(
                value = name,
                onValueChange = { name = it },
                label = { Text("Full name") },
                singleLine = true,
                shape = RectangleShape,
                modifier = Modifier.fillMaxWidth(),
            )
            PrimaryButton(
                text = if (saving) "SAVING..." else "SAVE CHANGES",
                enabled = !saving,
                onClick = {
                    errorMsg = null
                    saving = true
                    vm.updateProfile(
                        name = name,
                        onSuccess = { saving = false; onBack() },
                        onError = { err -> saving = false; errorMsg = err },
                    )
                },
                modifier = Modifier.fillMaxWidth(),
            )
        }
    }
}

@Composable
fun AddressesScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
) {
    LaunchedEffect(Unit) { vm.loadAddresses() }

    var showForm by remember { mutableStateOf(false) }
    var editId by remember { mutableStateOf(0) }
    var label by remember { mutableStateOf("Home") }
    var recipient by remember { mutableStateOf(vm.user?.name ?: "") }
    var phone by remember { mutableStateOf(vm.user?.phone ?: "") }
    var address by remember { mutableStateOf("") }
    var city by remember { mutableStateOf("") }
    var region by remember { mutableStateOf("") }
    var pin by remember { mutableStateOf("") }
    var isDefault by remember { mutableStateOf(true) }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var saving by remember { mutableStateOf(false) }

    fun openForm(existing: AddressDto? = null) {
        errorMsg = null
        if (existing != null) {
            editId = existing.id
            label = existing.label
            recipient = existing.recipient
            phone = existing.phone
            address = existing.address
            city = existing.city
            region = existing.region
            pin = existing.pin
            isDefault = existing.isDefault
        } else {
            editId = 0
            label = "Home"
            recipient = vm.user?.name ?: ""
            phone = vm.user?.phone ?: ""
            address = ""
            city = ""
            region = ""
            pin = ""
            isDefault = vm.addresses.isEmpty()
        }
        showForm = true
    }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        Row(
            modifier = Modifier.fillMaxWidth().background(Color.White).padding(horizontal = 8.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                IconButton(onClick = { if (showForm) showForm = false else onBack() }) {
                    Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
                }
                Text(
                    if (showForm) (if (editId > 0) "Edit address" else "Add address") else "Saved addresses",
                    fontFamily = FontFamily.Serif,
                    fontSize = 22.sp,
                    color = Ink,
                )
            }
            if (!showForm) {
                TextButton(onClick = { openForm(null) }) {
                    Text("+ ADD", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = Accent)
                }
            }
        }
        HorizontalDivider(color = Line)

        if (showForm) {
            LazyColumn(
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                if (!errorMsg.isNullOrBlank()) {
                    item {
                        Box(Modifier.fillMaxWidth().background(ErrorBg).border(1.dp, ErrorRed).padding(12.dp)) {
                            Text(errorMsg!!, color = ErrorRed, fontSize = 13.sp)
                        }
                    }
                }
                item { OutlinedTextField(label, { label = it }, label = { Text("Label (e.g. Home, Work)") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
                item { OutlinedTextField(recipient, { recipient = it }, label = { Text("Recipient full name") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
                item { OutlinedTextField(phone, { phone = it }, label = { Text("Phone number") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone), modifier = Modifier.fillMaxWidth()) }
                item { OutlinedTextField(address, { address = it }, label = { Text("Street address / Landmark") }, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
                item {
                    Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        OutlinedTextField(city, { city = it }, label = { Text("City") }, singleLine = true, shape = RectangleShape, modifier = Modifier.weight(1f))
                        OutlinedTextField(pin, { if (it.length <= 6) pin = it.filter(Char::isDigit) }, label = { Text("PIN code") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), modifier = Modifier.weight(0.7f))
                    }
                }
                item { OutlinedTextField(region, { region = it }, label = { Text("State / Region (optional)") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
                item {
                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.clickable { isDefault = !isDefault }) {
                        Checkbox(checked = isDefault, onCheckedChange = { isDefault = it })
                        Text("Set as default delivery address", fontSize = 13.sp, color = Ink)
                    }
                }
                item {
                    PrimaryButton(
                        text = if (saving) "SAVING..." else "SAVE ADDRESS",
                        enabled = !saving,
                        onClick = {
                            errorMsg = null
                            saving = true
                            vm.saveAddress(
                                AddressSaveRequest(
                                    id = editId,
                                    label = label.ifBlank { "Home" },
                                    recipient = recipient,
                                    phone = phone,
                                    address = address,
                                    city = city,
                                    region = region,
                                    pin = pin,
                                    isDefault = isDefault,
                                ),
                                onSuccess = { saving = false; showForm = false },
                                onError = { err -> saving = false; errorMsg = err },
                            )
                        },
                        modifier = Modifier.fillMaxWidth(),
                    )
                }
            }
        } else if (vm.isLoadingAddresses) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.addresses.isEmpty()) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox(
                    title = "No saved addresses",
                    subtitle = "Save your delivery address for faster checkout.",
                    actionLabel = "Add address",
                    onAction = { openForm(null) },
                )
            }
        } else {
            LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(vm.addresses, key = { it.id }) { a ->
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(Color.White)
                            .border(1.dp, if (a.isDefault) Ink else Line)
                            .padding(14.dp),
                    ) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                            Text(a.label.uppercase(), fontSize = 11.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Accent)
                            if (a.isDefault) {
                                Surface(color = Ink) {
                                    Text("DEFAULT", fontSize = 10.sp, fontWeight = FontWeight.Bold, color = Color.White, modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp))
                                }
                            }
                        }
                        Spacer(Modifier.height(6.dp))
                        Text(a.recipient, fontWeight = FontWeight.Bold, fontSize = 14.sp, color = Ink)
                        Text(
                            buildString {
                                append(a.address)
                                if (a.city.isNotBlank()) append(", ${a.city}")
                                if (a.region.isNotBlank()) append(", ${a.region}")
                                if (a.pin.isNotBlank()) append(" - ${a.pin}")
                            },
                            fontSize = 13.sp,
                            color = Muted,
                        )
                        Text("Phone: ${a.phone}", fontSize = 12.sp, color = Muted)
                        Spacer(Modifier.height(10.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            if (!a.isDefault) {
                                Text(
                                    "Set default",
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold,
                                    color = Ink,
                                    modifier = Modifier.clickable { vm.setDefaultAddress(a.id) },
                                )
                            }
                            Text(
                                "Edit",
                                fontSize = 12.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = Accent,
                                modifier = Modifier.clickable { openForm(a) },
                            )
                            Text(
                                "Delete",
                                fontSize = 12.sp,
                                fontWeight = FontWeight.SemiBold,
                                color = ErrorRed,
                                modifier = Modifier.clickable { vm.deleteAddress(a.id) },
                            )
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun TicketsScreen(
    vm: StoreViewModel,
    onBack: () -> Unit,
    onNewTicket: () -> Unit,
    onTicketClick: (String) -> Unit,
) {
    LaunchedEffect(Unit) { vm.loadTickets() }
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
                Text("Support tickets", fontFamily = FontFamily.Serif, fontSize = 22.sp, color = Ink)
            }
            TextButton(onClick = onNewTicket) {
                Text("+ NEW", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = Accent)
            }
        }
        HorizontalDivider(color = Line)

        if (vm.isLoadingTickets) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.tickets.isEmpty()) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox(
                    title = "No support tickets yet",
                    subtitle = "Need help with an order or product? Open a support ticket and track replies here.",
                    actionLabel = "New ticket",
                    onAction = onNewTicket,
                )
            }
        } else {
            LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(vm.tickets, key = { it.id }) { t ->
                    val statusColor = when (t.status.lowercase()) {
                        "answered" -> SuccessGreen
                        "closed" -> Muted
                        else -> Accent
                    }
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(Color.White)
                            .border(1.dp, Line)
                            .clickable { onTicketClick(t.ticketNumber) }
                            .padding(14.dp),
                    ) {
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text(t.ticketNumber, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = Ink)
                            Text(t.statusLabel.uppercase(), fontSize = 11.sp, fontWeight = FontWeight.Bold, color = statusColor)
                        }
                        Spacer(Modifier.height(4.dp))
                        Text(t.subject, fontWeight = FontWeight.SemiBold, fontSize = 14.sp, color = Ink)
                        if (t.orderNumber.isNotBlank()) {
                            Text("Order: ${t.orderNumber}", fontSize = 12.sp, color = Muted)
                        }
                        Spacer(Modifier.height(4.dp))
                        Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${t.replyCount} message(s)", fontSize = 11.sp, color = Muted)
                            Text(t.updatedAt.ifBlank { t.createdAt }, fontSize = 11.sp, color = Muted)
                        }
                    }
                }
            }
        }
    }
}

@Composable
fun TicketDetailScreen(
    vm: StoreViewModel,
    ticketNumber: String,
    onBack: () -> Unit,
) {
    LaunchedEffect(ticketNumber) { vm.loadTicketDetail(ticketNumber) }
    val t = vm.selectedTicket
    var replyText by remember { mutableStateOf("") }
    var sending by remember { mutableStateOf(false) }
    var errMsg by remember { mutableStateOf<String?>(null) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Ticket $ticketNumber", onBack)
        if (vm.isLoadingTicketDetail || t == null) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
            return@Column
        }

        LazyColumn(
            modifier = Modifier.weight(1f),
            contentPadding = PaddingValues(16.dp),
            verticalArrangement = Arrangement.spacedBy(10.dp),
        ) {
            item {
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(14.dp)) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(t.ticketNumber, fontWeight = FontWeight.Bold, fontSize = 14.sp, color = Ink)
                        Text(t.statusLabel.uppercase(), fontSize = 11.sp, fontWeight = FontWeight.Bold, color = Accent)
                    }
                    Spacer(Modifier.height(4.dp))
                    Text(t.subject, fontWeight = FontWeight.Bold, fontSize = 16.sp, color = Ink)
                    if (t.orderNumber.isNotBlank()) {
                        Text("Order: ${t.orderNumber}", fontSize = 12.sp, color = Muted)
                    }
                }
            }
            items(t.replies, key = { it.id }) { r ->
                val isAdmin = r.senderType.equals("admin", ignoreCase = true)
                Column(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(if (isAdmin) Color(0xFFFFF8F0) else Color.White)
                        .border(1.dp, if (isAdmin) Accent else Line)
                        .padding(14.dp),
                ) {
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text(
                            if (isAdmin) "${r.senderName} · Support" else r.senderName,
                            fontWeight = FontWeight.Bold,
                            fontSize = 13.sp,
                            color = if (isAdmin) Accent else Ink,
                        )
                        Text(r.createdAt, fontSize = 11.sp, color = Muted)
                    }
                    Spacer(Modifier.height(6.dp))
                    Text(r.message, fontSize = 13.sp, color = Ink, lineHeight = 19.sp)
                }
            }
        }

        if (!t.status.equals("closed", ignoreCase = true)) {
            Surface(shadowElevation = 6.dp, color = Color.White) {
                Column(Modifier.fillMaxWidth().padding(12.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    if (!errMsg.isNullOrBlank()) {
                        Text(errMsg!!, color = ErrorRed, fontSize = 12.sp)
                    }
                    Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                        OutlinedTextField(
                            value = replyText,
                            onValueChange = { replyText = it },
                            placeholder = { Text("Write a reply...") },
                            maxLines = 3,
                            shape = RectangleShape,
                            modifier = Modifier.weight(1f),
                        )
                        PrimaryButton(
                            text = if (sending) "..." else "SEND",
                            enabled = !sending && replyText.isNotBlank(),
                            onClick = {
                                errMsg = null
                                sending = true
                                vm.replyTicket(
                                    ticketNumber = t.ticketNumber,
                                    message = replyText,
                                    onSuccess = { sending = false; replyText = "" },
                                    onError = { e -> sending = false; errMsg = e },
                                )
                            },
                            modifier = Modifier.height(54.dp),
                        )
                    }
                }
            }
        }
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
                    Text("Status: ${o.status.uppercase()} · ${o.paymentMethodLabel} (${o.paymentStatus})", fontSize = 13.sp, color = Accent)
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
    var orderNumber by remember { mutableStateOf("") }
    var subject by remember { mutableStateOf("") }
    var message by remember { mutableStateOf("") }
    var status by remember { mutableStateOf<String?>(null) }
    var isErr by remember { mutableStateOf(false) }
    var sending by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        SimpleTopBar("Contact & Support", onBack)
        LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            if (!status.isNullOrBlank()) {
                item {
                    Box(
                        Modifier.fillMaxWidth()
                            .background(if (isErr) ErrorBg else SuccessBg)
                            .border(1.dp, if (isErr) ErrorRed else SuccessGreen)
                            .padding(12.dp)
                    ) {
                        Text(status!!, color = if (isErr) ErrorRed else SuccessGreen, fontSize = 13.sp)
                    }
                }
            }
            item { OutlinedTextField(name, { name = it }, label = { Text("Full name") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(email, { email = it }, label = { Text("Email address") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(orderNumber, { orderNumber = it }, label = { Text("Order number (optional)") }, placeholder = { Text("ZZ-XXXXXXXXXXXX") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(subject, { subject = it }, label = { Text("Subject") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(message, { message = it }, label = { Text("How can we help?") }, minLines = 4, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item {
                PrimaryButton(
                    text = if (sending) "SENDING..." else "SEND MESSAGE",
                    enabled = !sending,
                    onClick = {
                        sending = true
                        status = null
                        vm.sendContact(
                            name = name,
                            email = email,
                            subject = subject.ifBlank { "App Support Request" },
                            message = message,
                            orderNumber = orderNumber,
                            onSuccess = { msg ->
                                sending = false
                                isErr = false
                                status = msg
                                message = ""
                                subject = ""
                                orderNumber = ""
                            },
                            onError = { err -> sending = false; isErr = true; status = err },
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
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
