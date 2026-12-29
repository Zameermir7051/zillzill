package com.zillzill.clothes.ui

import androidx.compose.foundation.ExperimentalFoundationApi
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.GridItemSpan
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.pager.HorizontalPager
import androidx.compose.foundation.pager.rememberPagerState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.text.KeyboardActions
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.ArrowBack
import androidx.compose.material.icons.outlined.*
import androidx.compose.material.icons.rounded.Favorite
import androidx.compose.material.icons.rounded.Star
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.RectangleShape
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.text.font.FontFamily
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextDecoration
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.zillzill.clothes.data.RatingBreakdownDto
import com.zillzill.clothes.data.formatInr
import com.zillzill.clothes.ui.theme.*

private data class CheckoutPaymentOption(val key: String, val title: String, val subtitle: String, val enabled: Boolean)

@Composable
fun HomeScreen(
    vm: StoreViewModel,
    onCategoryClick: (String, String) -> Unit,
    onProductClick: (Int) -> Unit,
) {
    if (vm.isLoadingHome && vm.homeProducts.isEmpty()) {
        Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
            CircularProgressIndicator(color = Ink)
        }
        return
    }
    if (vm.homeError != null && vm.homeProducts.isEmpty()) {
        Box(Modifier.fillMaxSize().padding(20.dp), contentAlignment = Alignment.Center) {
            EmptyBox(
                title = "Couldn't load store",
                subtitle = vm.homeError ?: "",
                actionLabel = "Retry",
                onAction = { vm.loadHome() },
            )
        }
        return
    }

    LazyVerticalGrid(
        columns = GridCells.Fixed(2),
        modifier = Modifier.fillMaxSize().background(CanvasBg),
        contentPadding = PaddingValues(16.dp),
        horizontalArrangement = Arrangement.spacedBy(12.dp),
        verticalArrangement = Arrangement.spacedBy(18.dp),
    ) {
        item(span = { GridItemSpan(2) }) {
            Column {
                Text(
                    text = "SHOP BY CATEGORY",
                    fontSize = 11.sp,
                    fontWeight = FontWeight.Bold,
                    letterSpacing = 1.6.sp,
                    color = Accent,
                )
                Spacer(Modifier.height(4.dp))
                Text(
                    text = "Explore the collection",
                    fontFamily = FontFamily.Serif,
                    fontSize = 28.sp,
                    color = Ink,
                )
                Spacer(Modifier.height(14.dp))
                LazyRow(
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    items(vm.categories, key = { it.id }) { cat ->
                        CategorySlideCard(
                            category = cat,
                            onClick = { onCategoryClick(cat.slug, cat.name) },
                        )
                    }
                }
                Spacer(Modifier.height(26.dp))
                Text(
                    text = "Shop the collection",
                    fontFamily = FontFamily.Serif,
                    fontSize = 26.sp,
                    color = Ink,
                )
            }
        }

        items(vm.homeProducts, key = { it.id }) { p ->
            ProductCard(product = p, onClick = { onProductClick(p.id) })
        }

        item(span = { GridItemSpan(2) }) {
            Spacer(Modifier.height(16.dp))
        }
    }
}

@Composable
fun ShopScreen(
    vm: StoreViewModel,
    initialQuery: String = "",
    initialCategorySlug: String = "",
    initialCategoryName: String = "",
    onBack: (() -> Unit)? = null,
    onCategoryClick: (String, String) -> Unit,
    onProductClick: (Int) -> Unit,
) {
    var query by remember(initialQuery) { mutableStateOf(initialQuery) }
    var activeCat by remember(initialCategorySlug) { mutableStateOf(initialCategorySlug) }
    var sort by remember { mutableStateOf("newest") }

    LaunchedEffect(activeCat, sort, initialQuery) {
        vm.loadShop(query = query, categorySlug = activeCat, sort = sort)
    }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        if (onBack != null || initialCategoryName.isNotBlank()) {
            Row(
                modifier = Modifier.fillMaxWidth().background(Color.White).padding(horizontal = 8.dp, vertical = 6.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                if (onBack != null) {
                    IconButton(onClick = onBack) {
                        Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
                    }
                }
                Text(
                    text = initialCategoryName.ifBlank { "Shop" },
                    fontFamily = FontFamily.Serif,
                    fontSize = 22.sp,
                    color = Ink,
                )
            }
            HorizontalDivider(color = Line)
        }

        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 10.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            OutlinedTextField(
                value = query,
                onValueChange = { query = it },
                placeholder = { Text("Search clothes, watches, footwear...") },
                singleLine = true,
                shape = RectangleShape,
                trailingIcon = {
                    if (query.isNotBlank()) {
                        IconButton(onClick = {
                            query = ""
                            vm.loadShop(query = "", categorySlug = activeCat, sort = sort)
                        }) {
                            Icon(Icons.Outlined.Close, contentDescription = "Clear", tint = Muted)
                        }
                    }
                },
                keyboardOptions = KeyboardOptions(imeAction = ImeAction.Search),
                keyboardActions = KeyboardActions(onSearch = { vm.loadShop(query = query, categorySlug = activeCat, sort = sort) }),
                colors = OutlinedTextFieldDefaults.colors(
                    focusedContainerColor = Color.White,
                    unfocusedContainerColor = Color.White,
                    focusedBorderColor = Ink,
                    unfocusedBorderColor = Line,
                ),
                modifier = Modifier.weight(1f),
            )
            PrimaryButton(
                text = "GO",
                onClick = { vm.loadShop(query = query, categorySlug = activeCat, sort = sort) },
                modifier = Modifier.height(54.dp),
            )
        }

        if (vm.shopSubcats.isNotEmpty()) {
            LazyRow(
                contentPadding = PaddingValues(horizontal = 16.dp, vertical = 6.dp),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
            ) {
                items(vm.shopSubcats, key = { it.id }) { sub ->
                    CategorySlideCard(
                        category = sub,
                        onClick = { onCategoryClick(sub.slug, sub.name) },
                        modifier = Modifier.width(128.dp),
                    )
                }
            }
        }

        LazyRow(
            contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp),
            horizontalArrangement = Arrangement.spacedBy(8.dp),
        ) {
            val sorts = listOf("newest" to "Newest", "price_asc" to "Price: Low–High", "price_desc" to "Price: High–Low")
            items(sorts) { (key, label) ->
                FilterChip(
                    selected = sort == key,
                    onClick = { sort = key },
                    label = { Text(label, fontSize = 12.sp) },
                    shape = RectangleShape,
                )
            }
            if (activeCat.isNotBlank()) {
                item {
                    FilterChip(
                        selected = false,
                        onClick = { activeCat = "" },
                        label = { Text("All categories", fontSize = 12.sp) },
                        shape = RectangleShape,
                    )
                }
            }
        }

        if (vm.shopDidYouMean.isNotBlank()) {
            Text(
                text = "Showing results for \"${vm.shopDidYouMean}\"",
                fontSize = 12.sp,
                color = Accent,
                fontWeight = FontWeight.SemiBold,
                modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp),
            )
        }

        if (vm.isLoadingShop) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
        } else if (vm.shopProducts.isEmpty()) {
            Box(Modifier.padding(16.dp)) {
                EmptyBox("No products found", "Try a different keyword or clear filters.")
            }
        } else {
            LazyVerticalGrid(
                columns = GridCells.Fixed(2),
                modifier = Modifier.fillMaxSize(),
                contentPadding = PaddingValues(16.dp),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                verticalArrangement = Arrangement.spacedBy(18.dp),
            ) {
                items(vm.shopProducts, key = { it.id }) { p ->
                    ProductCard(product = p, onClick = { onProductClick(p.id) })
                }
            }
        }
    }
}

@OptIn(ExperimentalFoundationApi::class)
@Composable
fun ProductDetailScreen(
    vm: StoreViewModel,
    productId: Int,
    onBack: () -> Unit,
    onProductClick: (Int) -> Unit,
    onBuyNow: () -> Unit,
) {
    LaunchedEffect(productId) {
        vm.loadProduct(productId)
    }

    val product = vm.selectedProduct
    var selectedSize by remember(productId, product?.id) {
        mutableStateOf(product?.sizeStock?.firstOrNull { it.available > 0 }?.size ?: product?.sizes?.firstOrNull() ?: "")
    }
    var pinInput by remember { mutableStateOf("") }
    var pinMessage by remember { mutableStateOf<String?>(null) }
    var pinOk by remember { mutableStateOf(false) }

    var reviewRating by remember(productId) { mutableStateOf(5) }
    var reviewName by remember(productId, vm.user?.id) { mutableStateOf(vm.user?.name ?: "") }
    var reviewEmail by remember(productId, vm.user?.id) { mutableStateOf(vm.user?.email ?: "") }
    var reviewTitle by remember(productId) { mutableStateOf("") }
    var reviewBody by remember(productId) { mutableStateOf("") }
    var reviewSubmitting by remember(productId) { mutableStateOf(false) }
    var reviewStatus by remember(productId) { mutableStateOf<String?>(null) }
    var reviewStatusOk by remember(productId) { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().background(Color.White)) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(horizontal = 8.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.SpaceBetween,
        ) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
            }
            if (product != null) {
                IconButton(onClick = { vm.toggleWishlist(product.id) }) {
                    Icon(
                        imageVector = if (product.inWishlist) Icons.Rounded.Favorite else Icons.Outlined.FavoriteBorder,
                        contentDescription = "Wishlist",
                        tint = if (product.inWishlist) Accent else Ink,
                    )
                }
            }
        }
        HorizontalDivider(color = Line)

        if (vm.isLoadingProduct || product == null) {
            Box(Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = Ink)
            }
            return@Column
        }

        val gallery = product.gallery.ifEmpty { listOf(product.image) }
        val pagerState = rememberPagerState(pageCount = { gallery.size })
        val sizeAvail = product.sizeStock.firstOrNull { it.size == selectedSize }?.available ?: product.stock

        LazyColumn(modifier = Modifier.weight(1f)) {
            item {
                Box(modifier = Modifier.fillMaxWidth().aspectRatio(4f / 5f).background(Cream)) {
                    HorizontalPager(state = pagerState, modifier = Modifier.fillMaxSize()) { idx ->
                        AsyncImage(
                            model = gallery[idx],
                            contentDescription = product.name,
                            contentScale = ContentScale.Crop,
                            modifier = Modifier.fillMaxSize(),
                        )
                    }
                    if (gallery.size > 1) {
                        Row(
                            modifier = Modifier.align(Alignment.BottomCenter).padding(12.dp),
                            horizontalArrangement = Arrangement.spacedBy(6.dp),
                        ) {
                            repeat(gallery.size) { i ->
                                Box(
                                    modifier = Modifier
                                        .size(if (pagerState.currentPage == i) 8.dp else 6.dp)
                                        .clip(CircleShape)
                                        .background(if (pagerState.currentPage == i) Ink else Color.White.copy(alpha = 0.7f)),
                                )
                            }
                        }
                    }
                }
            }

            item {
                Column(modifier = Modifier.padding(16.dp)) {
                    if (product.color.isNotBlank()) {
                        Text(product.color.uppercase(), fontSize = 11.sp, letterSpacing = 1.2.sp, color = Muted)
                        Spacer(Modifier.height(4.dp))
                    }
                    Text(product.name, fontFamily = FontFamily.Serif, fontSize = 26.sp, color = Ink)
                    Spacer(Modifier.height(6.dp))
                    if (product.ratingCount > 0) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Rounded.Star, contentDescription = null, tint = Color(0xFFC57B24), modifier = Modifier.size(16.dp))
                            Spacer(Modifier.width(4.dp))
                            Text(
                                "${String.format("%.1f", product.ratingAvg)} (${product.ratingCount} reviews)",
                                fontSize = 13.sp,
                                color = Muted,
                            )
                        }
                        Spacer(Modifier.height(8.dp))
                    }
                    Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        Text(formatInr(product.pricePaise), fontSize = 22.sp, fontWeight = FontWeight.Bold, color = Ink)
                        if (product.comparePaise > product.pricePaise) {
                            Text(
                                formatInr(product.comparePaise),
                                fontSize = 15.sp,
                                color = Muted,
                                textDecoration = TextDecoration.LineThrough,
                            )
                        }
                        if (product.discountPercent >= 10) {
                            Surface(color = SuccessBg) {
                                Text(
                                    "-${product.discountPercent}%",
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = SuccessGreen,
                                    modifier = Modifier.padding(horizontal = 7.dp, vertical = 3.dp),
                                )
                            }
                        }
                    }
                    Text("Inclusive of all taxes · Cash on delivery available", fontSize = 12.sp, color = Muted)

                    Spacer(Modifier.height(18.dp))
                    Text("SELECT SIZE", fontSize = 12.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Ink)
                    Spacer(Modifier.height(8.dp))
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(product.sizeStock) { ss ->
                            val selected = ss.size == selectedSize
                            val oos = ss.available <= 0
                            Box(
                                modifier = Modifier
                                    .sizeIn(minWidth = 54.dp, minHeight = 46.dp)
                                    .border(1.dp, if (selected) Ink else Line, RectangleShape)
                                    .background(
                                        when {
                                            selected -> Ink
                                            oos -> CanvasBg
                                            else -> Color.White
                                        }
                                    )
                                    .clickable { selectedSize = ss.size }
                                    .padding(horizontal = 12.dp, vertical = 8.dp),
                                contentAlignment = Alignment.Center,
                            ) {
                                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                                    Text(
                                        text = ss.size,
                                        color = if (selected) Color.White else if (oos) Muted else Ink,
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 13.sp,
                                        textDecoration = if (oos) TextDecoration.LineThrough else TextDecoration.None,
                                    )
                                    if (!oos && ss.available <= 3) {
                                        Text(
                                            text = "${ss.available} left",
                                            color = if (selected) Color(0xFFF5D5A7) else Accent,
                                            fontSize = 9.sp,
                                            fontWeight = FontWeight.SemiBold,
                                        )
                                    }
                                }
                            }
                        }
                    }
                    Spacer(Modifier.height(8.dp))
                    Text(
                        text = when {
                            sizeAvail <= 0 -> "Out of stock in $selectedSize"
                            sizeAvail <= 3 -> "Only $sizeAvail left in $selectedSize"
                            else -> "In stock"
                        },
                        fontSize = 12.sp,
                        fontWeight = FontWeight.SemiBold,
                        color = when {
                            sizeAvail <= 0 -> ErrorRed
                            sizeAvail <= 3 -> Accent
                            else -> SuccessGreen
                        },
                    )

                    Spacer(Modifier.height(14.dp))
                    OutlinedButton(
                        onClick = { vm.toggleWishlist(product.id) },
                        shape = RectangleShape,
                        border = androidx.compose.foundation.BorderStroke(1.dp, if (product.inWishlist) Accent else Ink),
                        colors = ButtonDefaults.outlinedButtonColors(
                            containerColor = Color.White,
                            contentColor = if (product.inWishlist) Accent else Ink,
                        ),
                        contentPadding = PaddingValues(vertical = 13.dp, horizontal = 16.dp),
                        modifier = Modifier.fillMaxWidth(),
                    ) {
                        Icon(
                            imageVector = if (product.inWishlist) Icons.Rounded.Favorite else Icons.Outlined.FavoriteBorder,
                            contentDescription = null,
                            tint = if (product.inWishlist) Accent else Ink,
                            modifier = Modifier.size(18.dp),
                        )
                        Spacer(Modifier.width(8.dp))
                        Text(
                            text = if (product.inWishlist) "SAVED IN WISHLIST" else "SAVE TO WISHLIST",
                            fontWeight = FontWeight.Bold,
                            letterSpacing = 1.sp,
                            fontSize = 12.sp,
                        )
                    }

                    Spacer(Modifier.height(16.dp))
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .border(1.dp, Line)
                            .background(CanvasBg)
                            .padding(14.dp),
                    ) {
                        Text("Check delivery date", fontSize = 13.sp, fontWeight = FontWeight.Bold, color = Ink)
                        Spacer(Modifier.height(8.dp))
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp), verticalAlignment = Alignment.CenterVertically) {
                            OutlinedTextField(
                                value = pinInput,
                                onValueChange = { if (it.length <= 6) pinInput = it.filter(Char::isDigit) },
                                placeholder = { Text("6-digit PIN code") },
                                singleLine = true,
                                shape = RectangleShape,
                                keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                                colors = OutlinedTextFieldDefaults.colors(
                                    focusedContainerColor = Color.White,
                                    unfocusedContainerColor = Color.White,
                                ),
                                modifier = Modifier.weight(1f),
                            )
                            SecondaryButton(
                                text = "CHECK",
                                onClick = {
                                    vm.checkPincode(pinInput) { res ->
                                        pinOk = res.ok
                                        pinMessage = if (res.ok) "${res.eta ?: "Delivery available"} · ${res.shipping ?: ""}" else (res.error ?: "Invalid PIN code")
                                    }
                                },
                                modifier = Modifier.height(54.dp),
                            )
                        }
                        if (!pinMessage.isNullOrBlank()) {
                            Spacer(Modifier.height(6.dp))
                            Text(pinMessage!!, fontSize = 12.sp, color = if (pinOk) SuccessGreen else ErrorRed, fontWeight = FontWeight.SemiBold)
                        }
                    }

                    if (product.description.isNotBlank()) {
                        Spacer(Modifier.height(20.dp))
                        Text("DETAILS", fontSize = 12.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Ink)
                        Spacer(Modifier.height(6.dp))
                        Text(product.description, fontSize = 14.sp, color = Muted, lineHeight = 21.sp)
                    }

                    if (product.completeTheLook.isNotEmpty()) {
                        Spacer(Modifier.height(26.dp))
                        HorizontalDivider(color = Line)
                        Spacer(Modifier.height(20.dp))
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.Bottom,
                        ) {
                            Column {
                                Text(
                                    "STYLED PAIRING",
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    letterSpacing = 1.4.sp,
                                    color = Accent,
                                )
                                Spacer(Modifier.height(4.dp))
                                Text(
                                    "Complete the look",
                                    fontFamily = FontFamily.Serif,
                                    fontSize = 24.sp,
                                    color = Ink,
                                )
                            }
                            if (product.completeTheLookTotalPaise > 0) {
                                Column(horizontalAlignment = Alignment.End) {
                                    Text("Full look", fontSize = 11.sp, color = Muted)
                                    Text(
                                        formatInr(product.completeTheLookTotalPaise),
                                        fontSize = 15.sp,
                                        fontWeight = FontWeight.Bold,
                                        color = Ink,
                                    )
                                }
                            }
                        }
                        Spacer(Modifier.height(14.dp))
                        product.completeTheLook.forEach { lp ->
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .border(1.dp, Line)
                                    .background(Color.White)
                                    .clickable { onProductClick(lp.id) }
                                    .padding(12.dp),
                                horizontalArrangement = Arrangement.spacedBy(12.dp),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                AsyncImage(
                                    model = lp.image,
                                    contentDescription = lp.name,
                                    contentScale = ContentScale.Crop,
                                    modifier = Modifier.size(86.dp).background(Cream),
                                )
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(
                                        lp.name,
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 14.sp,
                                        color = Ink,
                                        maxLines = 2,
                                        overflow = TextOverflow.Ellipsis,
                                    )
                                    if (lp.color.isNotBlank()) {
                                        Text(lp.color, fontSize = 12.sp, color = Muted)
                                    }
                                    Spacer(Modifier.height(4.dp))
                                    Text(
                                        formatInr(lp.pricePaise),
                                        fontWeight = FontWeight.Bold,
                                        fontSize = 14.sp,
                                        color = Ink,
                                    )
                                    Spacer(Modifier.height(8.dp))
                                    Row(
                                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                                        verticalAlignment = Alignment.CenterVertically,
                                    ) {
                                        SecondaryButton(
                                            text = "VIEW ITEM",
                                            onClick = { onProductClick(lp.id) },
                                            modifier = Modifier.height(36.dp),
                                        )
                                        Text(
                                            "Details",
                                            fontSize = 12.sp,
                                            fontWeight = FontWeight.SemiBold,
                                            color = Ink,
                                            textDecoration = TextDecoration.Underline,
                                            modifier = Modifier.clickable { onProductClick(lp.id) },
                                        )
                                    }
                                }
                            }
                            Spacer(Modifier.height(10.dp))
                        }
                    }

                    Spacer(Modifier.height(22.dp))
                    HorizontalDivider(color = Line)
                    Spacer(Modifier.height(20.dp))
                    Text(
                        "CUSTOMER FEEDBACK",
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Bold,
                        letterSpacing = 1.4.sp,
                        color = Accent,
                    )
                    Spacer(Modifier.height(4.dp))
                    Text(
                        "Ratings & verified reviews",
                        fontFamily = FontFamily.Serif,
                        fontSize = 24.sp,
                        color = Ink,
                    )
                    Spacer(Modifier.height(14.dp))

                    val breakdown = product.ratingBreakdown.ifEmpty {
                        (5 downTo 1).map { star ->
                            RatingBreakdownDto(star = star, count = product.reviews.count { it.rating == star })
                        }
                    }
                    val totalReviews = product.ratingCount.coerceAtLeast(product.reviews.size)
                    val avgRating = if (totalReviews > 0) product.ratingAvg else 0f

                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        Text(
                            String.format("%.1f", avgRating),
                            fontSize = 32.sp,
                            fontWeight = FontWeight.Bold,
                            color = Ink,
                        )
                        Row(horizontalArrangement = Arrangement.spacedBy(2.dp)) {
                            for (i in 1..5) {
                                Icon(
                                    imageVector = Icons.Rounded.Star,
                                    contentDescription = null,
                                    tint = if (i <= kotlin.math.round(avgRating).toInt()) Color(0xFFC57B24) else Line,
                                    modifier = Modifier.size(18.dp),
                                )
                            }
                        }
                        Text(
                            "$totalReviews ${if (totalReviews == 1) "review" else "reviews"}",
                            fontSize = 13.sp,
                            color = Muted,
                        )
                    }
                    Spacer(Modifier.height(12.dp))
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        breakdown.forEach { row ->
                            val frac = if (totalReviews > 0) row.count.toFloat() / totalReviews.toFloat() else 0f
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.spacedBy(10.dp),
                            ) {
                                Text(
                                    "${row.star} ★",
                                    fontSize = 12.sp,
                                    color = Ink,
                                    modifier = Modifier.width(28.dp),
                                )
                                Box(
                                    modifier = Modifier
                                        .weight(1f)
                                        .height(8.dp)
                                        .background(Cream),
                                ) {
                                    if (frac > 0f) {
                                        Box(
                                            modifier = Modifier
                                                .fillMaxWidth(frac.coerceIn(0f, 1f))
                                                .fillMaxHeight()
                                                .background(Ink),
                                        )
                                    }
                                }
                                Text(
                                    "${row.count}",
                                    fontSize = 12.sp,
                                    color = Muted,
                                    modifier = Modifier.width(24.dp),
                                )
                            }
                        }
                    }

                    Spacer(Modifier.height(18.dp))
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .border(1.dp, Line)
                            .background(CanvasBg)
                            .padding(16.dp),
                        verticalArrangement = Arrangement.spacedBy(10.dp),
                    ) {
                        Text("Write a review", fontWeight = FontWeight.Bold, fontSize = 17.sp, color = Ink)
                        Text("Your rating", fontSize = 12.sp, color = Muted)
                        Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            for (star in 1..5) {
                                val selected = reviewRating == star
                                Box(
                                    modifier = Modifier
                                        .border(1.dp, if (selected) Ink else Line)
                                        .background(if (selected) Ink else Color.White)
                                        .clickable { reviewRating = star }
                                        .padding(horizontal = 12.dp, vertical = 8.dp),
                                    contentAlignment = Alignment.Center,
                                ) {
                                    Text(
                                        "$star ★",
                                        fontSize = 12.sp,
                                        fontWeight = FontWeight.Bold,
                                        color = if (selected) Color.White else Ink,
                                    )
                                }
                            }
                        }
                        if (!reviewStatus.isNullOrBlank()) {
                            Box(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .background(if (reviewStatusOk) SuccessBg else ErrorBg)
                                    .border(1.dp, if (reviewStatusOk) SuccessGreen else ErrorRed)
                                    .padding(10.dp),
                            ) {
                                Text(
                                    reviewStatus!!,
                                    fontSize = 12.sp,
                                    color = if (reviewStatusOk) SuccessGreen else ErrorRed,
                                )
                            }
                        }
                        OutlinedTextField(
                            value = reviewName,
                            onValueChange = { reviewName = it },
                            label = { Text("Your name") },
                            singleLine = true,
                            shape = RectangleShape,
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedContainerColor = Color.White,
                                unfocusedContainerColor = Color.White,
                            ),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = reviewEmail,
                            onValueChange = { reviewEmail = it },
                            label = { Text("Your email (used to verify purchase)") },
                            singleLine = true,
                            shape = RectangleShape,
                            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedContainerColor = Color.White,
                                unfocusedContainerColor = Color.White,
                            ),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = reviewTitle,
                            onValueChange = { reviewTitle = it },
                            label = { Text("Review headline") },
                            singleLine = true,
                            shape = RectangleShape,
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedContainerColor = Color.White,
                                unfocusedContainerColor = Color.White,
                            ),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        OutlinedTextField(
                            value = reviewBody,
                            onValueChange = { reviewBody = it },
                            label = { Text("Your review") },
                            placeholder = { Text("Share how it fits, feels, and wears...") },
                            minLines = 3,
                            shape = RectangleShape,
                            colors = OutlinedTextFieldDefaults.colors(
                                focusedContainerColor = Color.White,
                                unfocusedContainerColor = Color.White,
                            ),
                            modifier = Modifier.fillMaxWidth(),
                        )
                        PrimaryButton(
                            text = if (reviewSubmitting) "SUBMITTING..." else "SUBMIT REVIEW",
                            enabled = !reviewSubmitting,
                            onClick = {
                                reviewStatus = null
                                reviewSubmitting = true
                                vm.submitReview(
                                    productId = product.id,
                                    rating = reviewRating,
                                    name = reviewName,
                                    email = reviewEmail,
                                    title = reviewTitle,
                                    body = reviewBody,
                                    onSuccess = { msg ->
                                        reviewSubmitting = false
                                        reviewStatusOk = true
                                        reviewStatus = msg
                                        reviewTitle = ""
                                        reviewBody = ""
                                    },
                                    onError = { err ->
                                        reviewSubmitting = false
                                        reviewStatusOk = false
                                        reviewStatus = err
                                    },
                                )
                            },
                            modifier = Modifier.fillMaxWidth(),
                        )
                    }

                    if (product.reviews.isNotEmpty()) {
                        Spacer(Modifier.height(16.dp))
                        product.reviews.forEach { rv ->
                            Column(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .border(1.dp, Line)
                                    .background(Color.White)
                                    .padding(14.dp),
                            ) {
                                Row(
                                    verticalAlignment = Alignment.CenterVertically,
                                    horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    modifier = Modifier.fillMaxWidth(),
                                ) {
                                    Row(horizontalArrangement = Arrangement.spacedBy(1.dp)) {
                                        for (i in 1..5) {
                                            Icon(
                                                imageVector = Icons.Rounded.Star,
                                                contentDescription = null,
                                                tint = if (i <= rv.rating) Color(0xFFC57B24) else Line,
                                                modifier = Modifier.size(14.dp),
                                            )
                                        }
                                    }
                                    if (rv.title.isNotBlank()) {
                                        Text(
                                            rv.title,
                                            fontWeight = FontWeight.Bold,
                                            fontSize = 14.sp,
                                            color = Ink,
                                            modifier = Modifier.weight(1f),
                                        )
                                    }
                                }
                                Spacer(Modifier.height(6.dp))
                                Text(rv.body, fontSize = 13.sp, color = Muted, lineHeight = 19.sp)
                                Spacer(Modifier.height(8.dp))
                                Row(
                                    modifier = Modifier.fillMaxWidth(),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically,
                                ) {
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(6.dp),
                                    ) {
                                        Text(rv.userName, fontWeight = FontWeight.SemiBold, fontSize = 12.sp, color = Ink)
                                        if (rv.verified) {
                                            Surface(color = SuccessBg) {
                                                Text(
                                                    "VERIFIED",
                                                    fontSize = 9.sp,
                                                    fontWeight = FontWeight.Bold,
                                                    color = SuccessGreen,
                                                    modifier = Modifier.padding(horizontal = 5.dp, vertical = 2.dp),
                                                )
                                            }
                                        }
                                    }
                                    if (rv.createdAt.isNotBlank()) {
                                        Text(rv.createdAt.take(10), fontSize = 11.sp, color = Muted)
                                    }
                                }
                            }
                            Spacer(Modifier.height(8.dp))
                        }
                    }

                    if (product.related.isNotEmpty()) {
                        Spacer(Modifier.height(22.dp))
                        Text("You may also like", fontFamily = FontFamily.Serif, fontSize = 22.sp, color = Ink)
                        Spacer(Modifier.height(12.dp))
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(12.dp)) {
                            items(product.related, key = { it.id }) { rp ->
                                ProductCard(
                                    product = rp,
                                    onClick = { onProductClick(rp.id) },
                                    modifier = Modifier.width(156.dp),
                                )
                            }
                        }
                    }
                }
            }
        }

        Surface(shadowElevation = 8.dp, color = Color.White) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 12.dp),
                horizontalArrangement = Arrangement.spacedBy(10.dp),
                verticalAlignment = Alignment.CenterVertically,
            ) {
                SecondaryButton(
                    text = if (sizeAvail > 0) "ADD TO BAG" else "SOLD OUT",
                    enabled = sizeAvail > 0,
                    onClick = { vm.addToCart(product, selectedSize, sizeAvail) },
                    modifier = Modifier.weight(1f),
                )
                PrimaryButton(
                    text = if (sizeAvail > 0) "BUY NOW" else "SOLD OUT",
                    enabled = sizeAvail > 0,
                    onClick = {
                        if (vm.startBuyNow(product, selectedSize, sizeAvail)) onBuyNow()
                    },
                    modifier = Modifier.weight(1f),
                )
            }
        }
    }
}

@Composable
fun CartScreen(
    vm: StoreViewModel,
    onContinueShopping: () -> Unit,
    onCheckout: () -> Unit,
) {
    LaunchedEffect(vm.user?.id) {
        if (vm.user != null) vm.loadCart()
    }
    Column(modifier = Modifier.fillMaxSize().background(CanvasBg).padding(16.dp)) {
        Text("Shopping bag", fontFamily = FontFamily.Serif, fontSize = 28.sp, color = Ink)
        Spacer(Modifier.height(16.dp))

        if (vm.cart.isEmpty()) {
            EmptyBox(
                title = "Your bag is empty",
                subtitle = "Explore our latest collection and add pieces you love.",
                actionLabel = "Shop now",
                onAction = onContinueShopping,
            )
            return@Column
        }

        LazyColumn(modifier = Modifier.weight(1f), verticalArrangement = Arrangement.spacedBy(12.dp)) {
            items(vm.cart, key = { "${it.productId}_${it.size}" }) { item ->
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(Color.White)
                        .border(1.dp, Line)
                        .padding(12.dp),
                    horizontalArrangement = Arrangement.spacedBy(12.dp),
                ) {
                    AsyncImage(
                        model = item.image,
                        contentDescription = item.name,
                        contentScale = ContentScale.Crop,
                        modifier = Modifier.width(84.dp).height(106.dp).background(Cream),
                    )
                    Column(modifier = Modifier.weight(1f)) {
                        Text(item.name, fontWeight = FontWeight.Bold, fontSize = 14.sp, maxLines = 2)
                        Text("${item.color} · Size ${item.size}", fontSize = 12.sp, color = Muted)
                        Spacer(Modifier.height(4.dp))
                        Text(formatInr(item.pricePaise * item.quantity), fontWeight = FontWeight.Bold, fontSize = 14.sp)
                        Spacer(Modifier.height(8.dp))
                        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            Row(
                                modifier = Modifier.border(1.dp, Line),
                                verticalAlignment = Alignment.CenterVertically,
                            ) {
                                TextButton(
                                    onClick = { vm.updateCartQty(item.productId, item.size, -1) },
                                    contentPadding = PaddingValues(0.dp),
                                    modifier = Modifier.size(34.dp),
                                ) { Text("−", color = Ink, fontSize = 18.sp) }
                                Text("${item.quantity}", fontSize = 13.sp, fontWeight = FontWeight.Bold)
                                TextButton(
                                    onClick = { vm.updateCartQty(item.productId, item.size, 1) },
                                    contentPadding = PaddingValues(0.dp),
                                    modifier = Modifier.size(34.dp),
                                ) { Text("+", color = Ink, fontSize = 18.sp) }
                            }
                            Text(
                                "Remove",
                                fontSize = 12.sp,
                                color = ErrorRed,
                                textDecoration = TextDecoration.Underline,
                                modifier = Modifier.clickable { vm.removeFromCart(item.productId, item.size) },
                            )
                        }
                    }
                }
            }
        }

        Spacer(Modifier.height(12.dp))
        Column(modifier = Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(16.dp)) {
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("Subtotal", color = Muted)
                Text(formatInr(vm.cartSubtotalPaise), fontWeight = FontWeight.SemiBold)
            }
            Spacer(Modifier.height(4.dp))
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("Shipping", color = Muted)
                Text(if (vm.cartShippingPaise == 0) "Free" else formatInr(vm.cartShippingPaise), fontWeight = FontWeight.SemiBold)
            }
            HorizontalDivider(Modifier.padding(vertical = 10.dp), color = Line)
            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                Text("Total", fontWeight = FontWeight.Bold, fontSize = 16.sp)
                Text(formatInr(vm.cartTotalPaise), fontWeight = FontWeight.Bold, fontSize = 16.sp)
            }
            Spacer(Modifier.height(14.dp))
            PrimaryButton("PROCEED TO CHECKOUT", onClick = onCheckout, modifier = Modifier.fillMaxWidth())
        }
    }
}

@Composable
fun CheckoutScreen(
    vm: StoreViewModel,
    isBuyNow: Boolean = false,
    onBack: () -> Unit,
    onOrderPlaced: (String) -> Unit,
) {
    LaunchedEffect(vm.user?.id) {
        if (vm.user != null) vm.loadAddresses()
    }

    var name by remember { mutableStateOf(vm.user?.name ?: "") }
    var email by remember { mutableStateOf(vm.user?.email ?: "") }
    var phone by remember { mutableStateOf(vm.user?.phone ?: "") }
    var address by remember { mutableStateOf("") }
    var city by remember { mutableStateOf("") }
    var state by remember { mutableStateOf("") }
    var pin by remember { mutableStateOf(vm.lastCheckedPin) }
    var selectedAddressId by remember { mutableStateOf<Int?>(null) }
    var errorMsg by remember { mutableStateOf<String?>(null) }
    var submitting by remember { mutableStateOf(false) }
    var selectedPayment by remember { mutableStateOf("cod") }

    LaunchedEffect(vm.addresses) {
        if (address.isBlank() && vm.addresses.isNotEmpty()) {
            val def = vm.addresses.firstOrNull { it.isDefault } ?: vm.addresses.first()
            selectedAddressId = def.id
            if (def.recipient.isNotBlank()) name = def.recipient
            if (def.phone.isNotBlank()) phone = def.phone
            address = def.address
            city = def.city
            state = def.region
            if (def.pin.isNotBlank()) pin = def.pin
        }
    }

    Column(modifier = Modifier.fillMaxSize().background(CanvasBg)) {
        Row(
            modifier = Modifier.fillMaxWidth().background(Color.White).padding(horizontal = 8.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
        ) {
            IconButton(onClick = onBack) {
                Icon(Icons.AutoMirrored.Outlined.ArrowBack, contentDescription = "Back", tint = Ink)
            }
            Text(if (isBuyNow) "Express Checkout" else "Checkout", fontFamily = FontFamily.Serif, fontSize = 24.sp, color = Ink)
        }
        HorizontalDivider(color = Line)

        LazyColumn(
            modifier = Modifier.weight(1f),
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
            if (vm.addresses.isNotEmpty()) {
                item {
                    Column {
                        Text("SAVED ADDRESSES", fontSize = 11.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Muted)
                        Spacer(Modifier.height(6.dp))
                        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            items(vm.addresses, key = { it.id }) { a ->
                                FilterChip(
                                    selected = selectedAddressId == a.id,
                                    onClick = {
                                        selectedAddressId = a.id
                                        if (a.recipient.isNotBlank()) name = a.recipient
                                        if (a.phone.isNotBlank()) phone = a.phone
                                        address = a.address
                                        city = a.city
                                        state = a.region
                                        pin = a.pin
                                    },
                                    label = { Text("${a.label} · ${a.city}", fontSize = 12.sp) },
                                    shape = RectangleShape,
                                )
                            }
                        }
                    }
                }
            }
            item { OutlinedTextField(name, { name = it }, label = { Text("Full name") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(email, { email = it }, label = { Text("Email address") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(phone, { phone = it }, label = { Text("Phone number") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone), modifier = Modifier.fillMaxWidth()) }
            item { OutlinedTextField(address, { address = it }, label = { Text("Street address / Landmark") }, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item {
                Row(horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(city, { city = it }, label = { Text("City") }, singleLine = true, shape = RectangleShape, modifier = Modifier.weight(1f))
                    OutlinedTextField(pin, { if (it.length <= 6) pin = it.filter(Char::isDigit) }, label = { Text("PIN code") }, singleLine = true, shape = RectangleShape, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), modifier = Modifier.weight(0.7f))
                }
            }
            item { OutlinedTextField(state, { state = it }, label = { Text("State (optional)") }, singleLine = true, shape = RectangleShape, modifier = Modifier.fillMaxWidth()) }
            item {
                val paymentOptions = listOf(
                    CheckoutPaymentOption("cod", "Cash on Delivery (COD)", "Pay cash or UPI when your order arrives", true),
                    CheckoutPaymentOption("upi", "UPI (GPay / PhonePe / Paytm)", "Instant UPI payment · coming soon", false),
                    CheckoutPaymentOption("card", "Credit / Debit Card", "Visa, Mastercard, RuPay · coming soon", false),
                    CheckoutPaymentOption("netbanking", "Net Banking", "All major Indian banks · coming soon", false),
                    CheckoutPaymentOption("wallet", "Wallets", "Paytm, Amazon Pay, Mobikwik · coming soon", false),
                )
                Column(Modifier.fillMaxWidth().background(Color.White).border(1.dp, Line).padding(14.dp)) {
                    Text("PAYMENT METHOD", fontSize = 11.sp, fontWeight = FontWeight.Bold, letterSpacing = 1.sp, color = Muted)
                    Spacer(Modifier.height(8.dp))
                    paymentOptions.forEach { opt ->
                        val active = opt.enabled && selectedPayment == opt.key
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(bottom = 8.dp)
                                .background(
                                    when {
                                        !opt.enabled -> Color(0xFFF7F5F2)
                                        active -> CanvasBg
                                        else -> Color.White
                                    }
                                )
                                .border(if (active) 1.5.dp else 1.dp, if (active) Ink else Line)
                                .clickable(enabled = opt.enabled) { selectedPayment = opt.key }
                                .padding(horizontal = 10.dp, vertical = 10.dp),
                            verticalAlignment = Alignment.CenterVertically,
                        ) {
                            RadioButton(
                                selected = active,
                                enabled = opt.enabled,
                                onClick = { if (opt.enabled) selectedPayment = opt.key },
                                colors = RadioButtonDefaults.colors(
                                    selectedColor = Ink,
                                    unselectedColor = Muted,
                                    disabledSelectedColor = Muted,
                                    disabledUnselectedColor = Line,
                                ),
                            )
                            Spacer(Modifier.width(6.dp))
                            Column(Modifier.weight(1f)) {
                                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                                    Text(
                                        opt.title,
                                        fontWeight = FontWeight.SemiBold,
                                        fontSize = 14.sp,
                                        color = if (opt.enabled) Ink else Muted,
                                    )
                                    if (!opt.enabled) {
                                        Box(
                                            modifier = Modifier
                                                .background(Color(0xFFEBE6DE))
                                                .padding(horizontal = 6.dp, vertical = 2.dp),
                                        ) {
                                            Text("COMING SOON", fontSize = 9.sp, fontWeight = FontWeight.Bold, color = Muted, letterSpacing = 0.4.sp)
                                        }
                                    }
                                }
                                Text(opt.subtitle, fontSize = 11.sp, color = Muted)
                            }
                        }
                    }
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(Color(0xFFF5F1EB))
                            .border(1.dp, Line)
                            .padding(10.dp),
                    ) {
                        Text(
                            "Online payments (UPI, cards, net banking & wallets) will be enabled once the payment gateway is connected. Please use Cash on Delivery for now.",
                            fontSize = 12.sp,
                            color = Ink,
                        )
                    }
                    Spacer(Modifier.height(8.dp))
                    Spacer(Modifier.height(4.dp))
                    val payableTotal = vm.checkoutTotalPaise(isBuyNow)
                    if (isBuyNow && vm.buyNowItem != null) {
                        val bn = vm.buyNowItem!!
                        Text("${bn.name} (Size ${bn.size}) × ${bn.quantity}", fontSize = 12.sp, color = Muted)
                        Spacer(Modifier.height(6.dp))
                    }
                    Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                        Text("Total payable", color = Muted)
                        Text(formatInr(payableTotal), fontWeight = FontWeight.Bold, fontSize = 16.sp)
                    }
                }
            }
            item {
                PrimaryButton(
                    text = if (submitting) "PLACING ORDER..." else "PLACE ORDER (${formatInr(vm.checkoutTotalPaise(isBuyNow))})",
                    enabled = !submitting,
                    onClick = {
                        val trimmedPhone = phone.trim()
                        val phoneDigits = trimmedPhone.filter(Char::isDigit)
                        val phoneAllowed = Regex("^[+0-9() -]{7,32}$").matches(trimmedPhone)
                        val cleanPin = pin.trim()
                        val pinValid = Regex("^[1-9][0-9]{5}$").matches(cleanPin)
                        when {
                            !phoneAllowed || phoneDigits.length < 7 || phoneDigits.length > 15 -> {
                                errorMsg = "Please enter a valid phone number (7–15 digits)."
                                return@PrimaryButton
                            }
                            !pinValid -> {
                                errorMsg = "Please enter a valid 6-digit Indian PIN code."
                                return@PrimaryButton
                            }
                        }
                        errorMsg = null
                        submitting = true
                        vm.placeOrder(
                            name, email, phone, address, city, state, pin,
                            isBuyNow = isBuyNow,
                            paymentMethod = selectedPayment,
                            onSuccess = { orderNum ->
                                submitting = false
                                onOrderPlaced(orderNum)
                            },
                            onError = { err ->
                                submitting = false
                                errorMsg = err
                            },
                        )
                    },
                    modifier = Modifier.fillMaxWidth(),
                )
            }
        }
    }
}
