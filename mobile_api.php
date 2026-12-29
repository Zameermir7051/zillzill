<?php
declare(strict_types=1);
require __DIR__.'/inc/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function mobileJson(array $data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function mobileEnsureTokens(): void {
    global $db;
    static $ready = false;
    if ($ready) return;
    $ready = true;
    $db->exec("CREATE TABLE IF NOT EXISTS mobile_tokens (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token_hash CHAR(64) NOT NULL UNIQUE,
        device_label VARCHAR(120) NOT NULL DEFAULT 'Android App',
        expires_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_mobile_user (user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function mobileBody(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return $_POST ?: [];
    $dec = json_decode($raw, true);
    return is_array($dec) ? $dec : ($_POST ?: []);
}

function mobileBaseUrl(): string {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'zillzill.site.je');
    return $scheme.'://'.$host;
}

function mobileAbsUrl(string $path): string {
    $path = trim($path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return mobileBaseUrl().'/'.ltrim($path, '/');
}

function mobileBearerToken(): string {
    $hdr = (string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($hdr), $m)) {
        return strtolower($m[1]);
    }
    return '';
}

function mobileIssueToken(int $uid, string $label = 'Android App'): string {
    mobileEnsureTokens();
    $raw = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw);
    q('INSERT INTO mobile_tokens(user_id,token_hash,device_label,expires_at) VALUES (?,?,?,DATE_ADD(NOW(),INTERVAL 30 DAY))', [
        $uid,
        $hash,
        substr(trim($label) !== '' ? trim($label) : 'Android App', 0, 120),
    ]);
    return $raw;
}

function mobileUser(): ?array {
    static $done = false, $user = null;
    if ($done) return $user;
    $done = true;
    $tok = mobileBearerToken();
    if ($tok === '') return null;
    mobileEnsureTokens();
    $hash = hash('sha256', $tok);
    $row = one(
        'SELECT u.* FROM mobile_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND t.expires_at>NOW() AND u.active=1',
        [$hash]
    );
    $user = $row ?: null;
    return $user;
}

function mobileRequireUser(): array {
    $u = mobileUser();
    if (!$u) mobileJson(['ok' => false, 'error' => 'Please sign in to continue.'], 401);
    return $u;
}

function mobileUserAddresses(int $uid): array {
    try {
        $rows = all('SELECT * FROM customer_addresses WHERE user_id=? ORDER BY is_default DESC, id DESC', [$uid]);
    } catch (Throwable $e) {
        return [];
    }
    return array_map(fn($a) => [
        'id' => (int)$a['id'],
        'label' => (string)($a['label'] ?? 'Home'),
        'recipient' => (string)($a['recipient'] ?? ''),
        'phone' => (string)($a['phone'] ?? ''),
        'address' => (string)($a['address'] ?? ''),
        'city' => (string)($a['city'] ?? ''),
        'region' => (string)($a['region'] ?? ''),
        'pin' => (string)($a['pin'] ?? ''),
        'isDefault' => !empty($a['is_default']),
    ], $rows);
}

function mobileTicketDetailPayload(array $t): array {
    $replies = supportReplies((int)$t['id']);
    $replyOut = array_map(fn($r) => [
        'id' => (int)$r['id'],
        'senderType' => (string)($r['sender_type'] ?? 'customer'),
        'senderName' => (string)($r['sender_name'] ?? 'Customer'),
        'message' => (string)($r['message'] ?? ''),
        'createdAt' => (string)($r['created_at'] ?? ''),
    ], $replies);
    $status = (string)($t['status'] ?? 'open');
    return [
        'id' => (int)$t['id'],
        'ticketNumber' => (string)$t['ticket_number'],
        'orderNumber' => (string)($t['order_number'] ?? ''),
        'subject' => (string)$t['subject'],
        'status' => $status,
        'statusLabel' => supportStatusLabel($status),
        'createdAt' => (string)($t['created_at'] ?? ''),
        'updatedAt' => (string)($t['updated_at'] ?? ''),
        'replies' => $replyOut,
    ];
}

function mobileUserPayload(array $u): array {
    $uid = (int)$u['id'];
    $wishCount = (int)scalar('SELECT COUNT(*) FROM wishlist WHERE user_id=?', [$uid]);
    $orderCount = (int)scalar('SELECT COUNT(*) FROM orders WHERE user_id=?', [$uid]);
    $addressCount = 0;
    try {
        $addressCount = (int)scalar('SELECT COUNT(*) FROM customer_addresses WHERE user_id=?', [$uid]);
    } catch (Throwable $e) {
        $addressCount = 0;
    }
    $ticketCount = 0;
    try {
        $ticketCount = count(supportUserTickets($u));
    } catch (Throwable $e) {
        $ticketCount = 0;
    }
    $loyalty = [
        'points' => 0,
        'spentPaise' => 0,
        'orders' => $orderCount,
        'tier' => 'Bronze',
        'refCode' => '',
    ];
    try {
        $ls = userLoyaltySummary($u);
        $loyalty = [
            'points' => (int)($ls['points'] ?? 0),
            'spentPaise' => (int)($ls['spent_paise'] ?? 0),
            'orders' => (int)($ls['orders'] ?? $orderCount),
            'tier' => (string)($ls['tier'] ?? 'Bronze'),
            'refCode' => (string)($ls['ref_code'] ?? ''),
        ];
    } catch (Throwable $e) {
        // Fallback to default loyalty summary
    }
    return [
        'id' => $uid,
        'name' => (string)$u['name'],
        'email' => (string)$u['email'],
        'phone' => (string)($u['phone'] ?? ''),
        'role' => (string)($u['role'] ?? 'customer'),
        'unreadNotifications' => unread($uid),
        'wishlistCount' => $wishCount,
        'orderCount' => $orderCount,
        'addressCount' => $addressCount,
        'ticketCount' => $ticketCount,
        'loyalty' => $loyalty,
    ];
}

function mobileCategoryPayload(array $c, bool $includeSubs = false): array {
    $img = (string)($c['image'] ?? '');
    if ($img === '') $img = '/assets/cat-men.jpg';
    $out = [
        'id' => (int)$c['id'],
        'name' => (string)$c['name'],
        'slug' => (string)$c['slug'],
        'parentId' => isset($c['parent_id']) && $c['parent_id'] !== null ? (int)$c['parent_id'] : null,
        'image' => mobileAbsUrl($img),
    ];
    if ($includeSubs) {
        $subs = subCategories((int)$c['id']);
        $out['subcategories'] = array_map(fn($s) => mobileCategoryPayload($s, false), $subs);
    }
    return $out;
}

function mobileProductSummary(array $p, array $rMap = [], array $wishIds = []): array {
    $pid = (int)$p['id'];
    $price = (int)$p['price_paise'];
    $compare = (int)($p['compare_paise'] ?? 0);
    $disc = ($compare > $price && $compare > 0) ? (int)round((($compare - $price) / $compare) * 100) : 0;
    $r = $rMap[$pid] ?? null;
    return [
        'id' => $pid,
        'name' => (string)$p['name'],
        'sku' => (string)($p['sku'] ?? ''),
        'categoryId' => (int)($p['category_id'] ?? 0),
        'color' => (string)($p['color'] ?? ''),
        'image' => mobileAbsUrl((string)$p['image']),
        'pricePaise' => $price,
        'comparePaise' => $compare,
        'discountPercent' => $disc,
        'stock' => (int)($p['stock'] ?? 0),
        'sizes' => sizes($p),
        'ratingAvg' => $r ? (float)$r['avg'] : 0.0,
        'ratingCount' => $r ? (int)$r['count'] : 0,
        'inWishlist' => in_array($pid, $wishIds, true),
    ];
}

function mobileCartPayload(int $uid): array {
    $items = dbCartLoad($uid);
    $out = [];
    $dirty = false;
    foreach ($items as $key => $i) {
        $p = product((int)$i['id']);
        if (!$p) {
            unset($items[$key]);
            $dirty = true;
            continue;
        }
        $sz = (string)$i['size'];
        $avail = productSizeAvailable($p, $sz);
        if ($avail <= 0) {
            unset($items[$key]);
            $dirty = true;
            continue;
        }
        $qty = max(1, min(20, $avail, (int)$i['qty']));
        if ($qty !== (int)$i['qty']) {
            $items[$key]['qty'] = $qty;
            $dirty = true;
        }
        $out[] = [
            'productId' => (int)$p['id'],
            'name' => (string)$p['name'],
            'color' => (string)($p['color'] ?? ''),
            'image' => mobileAbsUrl((string)$p['image']),
            'size' => $sz,
            'pricePaise' => (int)$p['price_paise'],
            'quantity' => $qty,
            'maxStock' => $avail,
        ];
    }
    if ($dirty) {
        dbCartSave($uid, $items);
    }
    return $out;
}

function mobileWishlistIds(?array $u): array {
    if (!$u) return [];
    $rows = all('SELECT product_id FROM wishlist WHERE user_id=?', [(int)$u['id']]);
    return array_map(fn($r) => (int)$r['product_id'], $rows);
}

function mobileAppUpdatePayload(): array {
    $fallback = [
        'versionCode' => 2,
        'versionName' => '1.1.0',
        'downloadUrl' => 'https://github.com/Zameermir7051/zillzill/releases/latest/download/zillzill-app.apk',
        'releaseNotes' => '',
        'forceUpdate' => false,
    ];
    $file = __DIR__.'/app_version.json';
    if (!is_file($file)) return $fallback;
    $raw = @file_get_contents($file);
    if ($raw === false) return $fallback;
    $data = json_decode($raw, true);
    if (!is_array($data)) return $fallback;
    return [
        'versionCode' => max(1, (int)($data['versionCode'] ?? $fallback['versionCode'])),
        'versionName' => trim((string)($data['versionName'] ?? $fallback['versionName'])),
        'downloadUrl' => trim((string)($data['downloadUrl'] ?? $fallback['downloadUrl'])),
        'releaseNotes' => trim((string)($data['releaseNotes'] ?? '')),
        'forceUpdate' => !empty($data['forceUpdate']),
    ];
}


$act = (string)($_GET['action'] ?? '');
$method = (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    ensureCatalogSchema();
    ensureStorefrontFeaturesSchema();
    ensureSupportSchema();

    switch ($act) {
        case 'home': {
            $u = mobileUser();
            $wishIds = mobileWishlistIds($u);
            $cats = array_map(fn($c) => mobileCategoryPayload($c, true), topCategories());
            $products = all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 ORDER BY p.id DESC LIMIT 20');
            $rMap = productRatingsMap(array_column($products, 'id'));
            $items = array_map(fn($p) => mobileProductSummary($p, $rMap, $wishIds), $products);
            mobileJson([
                'ok' => true,
                'categories' => $cats,
                'products' => $items,
                'user' => $u ? mobileUserPayload($u) : null,
                'cart' => $u ? mobileCartPayload((int)$u['id']) : null,
                'whatsappPhone' => preg_replace('/[^0-9]/', '', (string)setting('whatsapp_phone', '')) ?? '',
                'shippingPaise' => (int)setting('shipping_paise', '9900'),
                'freeShippingPaise' => (int)setting('free_shipping_paise', '199900'),
                'appUpdate' => mobileAppUpdatePayload(),
            ]);
        }

        case 'app_version': {
            mobileJson([
                'ok' => true,
                'appUpdate' => mobileAppUpdatePayload(),
            ]);
        }

        case 'categories': {
            $cats = array_map(fn($c) => mobileCategoryPayload($c, true), topCategories());
            mobileJson(['ok' => true, 'categories' => $cats]);
        }

        case 'products': {
            $u = mobileUser();
            $wishIds = mobileWishlistIds($u);
            $qText = substr(trim((string)($_GET['q'] ?? '')), 0, 100);
            $catSlug = trim((string)($_GET['category'] ?? ''));
            $sort = (string)($_GET['sort'] ?? 'newest');
            $page = max(1, (int)($_GET['page'] ?? 1));
            $limit = min(40, max(1, (int)($_GET['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $selectedCat = null;
            $explicitCatId = 0;
            $subcats = [];

            if ($catSlug !== '') {
                $selectedCat = findCategoryBySlug($catSlug);
                if ($selectedCat) {
                    $explicitCatId = (int)$selectedCat['id'];
                    $subcats = array_map(fn($s) => mobileCategoryPayload($s, false), subCategories($explicitCatId));
                }
            }

            $order = match ($sort) {
                'price_asc' => 'p.price_paise ASC, p.id DESC',
                'price_desc' => 'p.price_paise DESC, p.id DESC',
                default => 'p.id DESC',
            };

            $runSearch = function (string $searchStr, int $catId, int $lim, int $off) use ($order): array {
                $where = 'p.active=1 AND c.active=1';
                $args = [];
                $sm = catalogResolveSmartSearch($searchStr, $catId);
                $eCat = (int)($sm['category_id'] ?? $catId);
                $aCat = $sm['auto_category'] ?? null;

                if ($eCat > 0) {
                    $cIds = categoryTreeIds($eCat);
                    if ($cIds) {
                        $in = implode(',', array_fill(0, count($cIds), '?'));
                        $where .= " AND p.category_id IN ($in)";
                        $args = array_merge($args, $cIds);
                    }
                }

                $remTokens = $sm['remaining_tokens'] ?? [];
                if (!empty($remTokens)) {
                    [$sClause, $sArgs] = catalogSearchClause($searchStr, $remTokens);
                    $where .= $sClause;
                    $args = array_merge($args, $sArgs);
                } elseif ($searchStr !== '' && !$aCat) {
                    [$sClause, $sArgs] = catalogSearchClause($searchStr);
                    $where .= $sClause;
                    $args = array_merge($args, $sArgs);
                }

                $sql = "SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN categories pc ON pc.id=c.parent_id WHERE $where ORDER BY $order LIMIT $lim OFFSET $off";
                return all($sql, $args);
            };

            $didYouMean = '';
            $rows = $runSearch($qText, $explicitCatId, $limit, $offset);

            if ($qText !== '' && empty($rows) && $page === 1) {
                $sug = (string)(suggestSearchQuery($qText) ?? '');
                if ($sug !== '') {
                    $didYouMean = $sug;
                    $rows = $runSearch($sug, $explicitCatId, $limit, 0);
                }
            }

            $rMap = productRatingsMap(array_column($rows, 'id'));
            $items = array_map(fn($p) => mobileProductSummary($p, $rMap, $wishIds), $rows);

            mobileJson([
                'ok' => true,
                'products' => $items,
                'category' => $selectedCat ? mobileCategoryPayload($selectedCat, false) : null,
                'subcategories' => $subcats,
                'didYouMean' => $didYouMean,
                'page' => $page,
            ]);
        }

        case 'product': {
            $id = max(0, (int)($_GET['id'] ?? 0));
            $p = $id > 0 ? product($id) : null;
            if (!$p) mobileJson(['ok' => false, 'error' => 'Product not found.'], 404);

            $u = mobileUser();
            $wishIds = mobileWishlistIds($u);
            $rMap = productRatingsMap([$id]);
            $summary = mobileProductSummary($p, $rMap, $wishIds);

            $galleryRows = productImages($p);
            $gallery = [];
            foreach ($galleryRows as $g) {
                $rawUrl = is_array($g) ? (string)($g['url'] ?? $g['image_url'] ?? $g['image_path'] ?? '') : (string)$g;
                $url = mobileAbsUrl($rawUrl);
                if ($url !== '' && !in_array($url, $gallery, true)) $gallery[] = $url;
            }
            if (!$gallery && $summary['image'] !== '') $gallery[] = $summary['image'];

            $sizeStock = [];
            foreach (sizes($p) as $sz) {
                $sizeStock[] = [
                    'size' => $sz,
                    'available' => productSizeAvailable($p, $sz),
                ];
            }

            $ratingStats = productRatingStats($id);
            $ratingBreakdown = [];
            for ($star = 5; $star >= 1; $star--) {
                $ratingBreakdown[] = [
                    'star' => $star,
                    'count' => (int)($ratingStats['dist'][$star] ?? 0),
                ];
            }

            $reviews = productReviews($id, 30);
            $reviewOut = array_map(fn($rv) => [
                'id' => (int)($rv['id'] ?? 0),
                'userName' => (string)($rv['reviewer_name'] ?? $rv['user_name'] ?? 'Customer'),
                'rating' => (int)($rv['rating'] ?? 5),
                'title' => (string)($rv['title'] ?? ''),
                'body' => (string)($rv['body'] ?? $rv['comment'] ?? ''),
                'verified' => !empty($rv['verified_purchase'] ?? $rv['verified'] ?? false),
                'createdAt' => (string)($rv['created_at'] ?? ''),
            ], $reviews);

            $lookRows = completeTheLookProducts($p, 3);
            $lookMap = productRatingsMap(array_column($lookRows, 'id'));
            $completeTheLook = array_map(fn($lp) => mobileProductSummary($lp, $lookMap, $wishIds), $lookRows);
            $lookTotalPaise = (int)$p['price_paise'];
            foreach ($lookRows as $lp) {
                $lookTotalPaise += (int)$lp['price_paise'];
            }

            $relatedRows = all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id<>? AND p.category_id=? ORDER BY p.id DESC LIMIT 6', [$id, (int)$p['category_id']]);
            if (count($relatedRows) < 4) {
                $relatedRows = all('SELECT p.* FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 AND p.id<>? ORDER BY p.id DESC LIMIT 6', [$id]);
            }
            $relMap = productRatingsMap(array_column($relatedRows, 'id'));
            $related = array_map(fn($rp) => mobileProductSummary($rp, $relMap, $wishIds), $relatedRows);

            mobileJson([
                'ok' => true,
                'product' => $summary + [
                    'description' => (string)($p['description'] ?? ''),
                    'gallery' => $gallery,
                    'sizeStock' => $sizeStock,
                    'ratingBreakdown' => $ratingBreakdown,
                    'reviews' => $reviewOut,
                    'completeTheLook' => $completeTheLook,
                    'completeTheLookTotalPaise' => $lookTotalPaise,
                    'related' => $related,
                ],
            ]);
        }

        case 'review_submit': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $u = mobileUser();
            $pid = max(0, (int)($b['productId'] ?? 0));
            $p = $pid > 0 ? product($pid) : null;
            if (!$p) mobileJson(['ok' => false, 'error' => 'Product not found.'], 404);
            $rating = max(1, min(5, (int)($b['rating'] ?? 5)));
            $rName = trim((string)($b['name'] ?? ''));
            if ($rName === '' && $u) $rName = (string)$u['name'];
            $rEmail = strtolower(trim((string)($b['email'] ?? '')));
            if ($rEmail === '' && $u) $rEmail = strtolower((string)$u['email']);
            $title = substr(trim((string)($b['title'] ?? '')), 0, 160);
            $body = substr(trim((string)($b['body'] ?? '')), 0, 2000);
            if ($rName === '' || strlen($rName) > 120) {
                mobileJson(['ok' => false, 'error' => 'Please enter your name.'], 400);
            }
            if (!filter_var($rEmail, FILTER_VALIDATE_EMAIL)) {
                mobileJson(['ok' => false, 'error' => 'Please enter a valid email address.'], 400);
            }
            if ($body === '') {
                mobileJson(['ok' => false, 'error' => 'Please write your review before submitting.'], 400);
            }
            $uid = $u ? (int)$u['id'] : null;
            $verified = hasVerifiedPurchase($pid, $uid, $rEmail) ? 1 : 0;
            q(
                'INSERT INTO product_reviews(product_id,user_id,reviewer_name,reviewer_email,rating,title,body,verified_purchase) VALUES (?,?,?,?,?,?,?,?)',
                [$pid, $uid, substr($rName, 0, 120), $rEmail, $rating, $title, $body, $verified]
            );
            mobileJson([
                'ok' => true,
                'verified' => (bool)$verified,
                'message' => $verified
                    ? 'Thank you! Your verified review has been published.'
                    : 'Thank you! Your review has been published.',
            ]);
        }

        case 'suggest': {
            $qText = trim((string)($_GET['q'] ?? ''));
            $res = searchAutocomplete($qText, 6);
            mobileJson(['ok' => true] + $res);
        }

        case 'pincode': {
            $pin = trim((string)($_GET['pin'] ?? ''));
            $subtotal = max(0, (int)($_GET['subtotal'] ?? 0));
            $res = checkPinDelivery($pin, $subtotal);
            mobileJson($res, !empty($res['ok']) ? 200 : 400);
        }

        case 'login': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $email = strtolower(trim((string)($b['email'] ?? '')));
            $pass = (string)($b['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $pass === '') {
                mobileJson(['ok' => false, 'error' => 'Enter your email and password.'], 400);
            }
            rate('login');
            $u = one('SELECT * FROM users WHERE email=? AND active=1', [$email]);
            if (!$u || !password_verify($pass, (string)$u['password_hash'])) {
                mobileJson(['ok' => false, 'error' => 'Invalid email or password.'], 401);
            }
            $token = mobileIssueToken((int)$u['id'], (string)($b['device'] ?? 'ZillZill Android'));
            mobileJson(['ok' => true, 'token' => $token, 'user' => mobileUserPayload($u)]);
        }

        case 'register': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $name = trim((string)($b['name'] ?? ''));
            $email = strtolower(trim((string)($b['email'] ?? '')));
            $pass = (string)($b['password'] ?? '');
            if ($name === '' || strlen($name) > 120) mobileJson(['ok' => false, 'error' => 'Enter your full name.'], 400);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) mobileJson(['ok' => false, 'error' => 'Enter a valid email address.'], 400);
            if (strlen($pass) < 12 || strlen($pass) > 72) mobileJson(['ok' => false, 'error' => 'Use a password of 12–72 characters.'], 400);
            if (one('SELECT id FROM users WHERE email=?', [$email])) mobileJson(['ok' => false, 'error' => 'An account with this email already exists.'], 409);

            $hash = password_hash($pass, PASSWORD_DEFAULT);
            if (mailConfigured()) {
                otpIssue('signup', $email, null, ['name' => $name, 'password_hash' => $hash], 'Verify your ZillZill Clothes account', 'Use this 6-digit code to finish creating your account:');
                mobileJson(['ok' => true, 'requiresOtp' => true, 'email' => $email, 'message' => 'We sent a 6-digit verification code to your email.']);
            }
            global $db;
            q('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)', [$name, $email, $hash]);
            $u = one('SELECT * FROM users WHERE id=?', [(int)$db->lastInsertId()]);
            $token = mobileIssueToken((int)$u['id'], (string)($b['device'] ?? 'ZillZill Android'));
            mobileJson(['ok' => true, 'requiresOtp' => false, 'token' => $token, 'user' => mobileUserPayload($u)]);
        }

        case 'register_verify': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $email = strtolower(trim((string)($b['email'] ?? '')));
            $otp = trim((string)($b['otp'] ?? ''));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\d{6}$/', $otp)) {
                mobileJson(['ok' => false, 'error' => 'Enter the 6-digit code sent to your email.'], 400);
            }
            $payload = otpVerify('signup', $email, $otp);
            if (!$payload) mobileJson(['ok' => false, 'error' => 'Invalid or expired verification code.'], 400);
            if (one('SELECT id FROM users WHERE email=?', [$email])) {
                mobileJson(['ok' => false, 'error' => 'An account with this email already exists.'], 409);
            }
            global $db;
            q('INSERT INTO users(name,email,password_hash) VALUES (?,?,?)', [(string)$payload['name'], $email, (string)$payload['password_hash']]);
            $u = one('SELECT * FROM users WHERE id=?', [(int)$db->lastInsertId()]);
            $token = mobileIssueToken((int)$u['id'], (string)($b['device'] ?? 'ZillZill Android'));
            mobileJson(['ok' => true, 'token' => $token, 'user' => mobileUserPayload($u)]);
        }

        case 'logout': {
            $tok = mobileBearerToken();
            if ($tok !== '') {
                mobileEnsureTokens();
                q('DELETE FROM mobile_tokens WHERE token_hash=?', [hash('sha256', $tok)]);
            }
            mobileJson(['ok' => true]);
        }

        case 'me': {
            $u = mobileRequireUser();
            mobileJson(['ok' => true, 'user' => mobileUserPayload($u)]);
        }

        case 'profile_update': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $b = mobileBody();
            $name = trim((string)($b['name'] ?? ''));
            if ($name === '' || strlen($name) > 120) {
                mobileJson(['ok' => false, 'error' => 'Enter a valid full name.'], 400);
            }
            q('UPDATE users SET name=? WHERE id=?', [$name, (int)$u['id']]);
            $fresh = one('SELECT * FROM users WHERE id=?', [(int)$u['id']]) ?: $u;
            mobileJson(['ok' => true, 'user' => mobileUserPayload($fresh), 'message' => 'Profile updated.']);
        }

        case 'addresses': {
            $u = mobileRequireUser();
            mobileJson(['ok' => true, 'addresses' => mobileUserAddresses((int)$u['id'])]);
        }

        case 'address_save': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $id = max(0, (int)($b['id'] ?? 0));
            $label = substr(trim((string)($b['label'] ?? 'Home')) ?: 'Home', 0, 40);
            $recipient = substr(trim((string)($b['recipient'] ?? '')), 0, 120);
            $phone = substr(trim((string)($b['phone'] ?? '')), 0, 30);
            $address = substr(trim((string)($b['address'] ?? '')), 0, 255);
            $city = substr(trim((string)($b['city'] ?? '')), 0, 80);
            $region = substr(trim((string)($b['region'] ?? '')), 0, 80);
            $pin = trim((string)($b['pin'] ?? ''));
            $isDefault = !empty($b['isDefault']) ? 1 : 0;

            $phoneDigits = preg_replace('/\D/', '', $phone);
            if ($recipient === '' || !preg_match('/^[+0-9() -]{7,32}$/D', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15 || $address === '' || $city === '' || !preg_match('/^[1-9][0-9]{5}$/D', $pin)) {
                mobileJson(['ok' => false, 'error' => 'Please enter recipient name, a valid phone number (7–15 digits), address, city, and 6-digit PIN code.'], 400);
            }

            $existingCount = (int)scalar('SELECT COUNT(*) FROM customer_addresses WHERE user_id=?', [$uid]);
            if ($id === 0 && $existingCount >= 20) {
                mobileJson(['ok' => false, 'error' => 'You can save up to 20 addresses.'], 400);
            }
            if ($existingCount === 0) {
                $isDefault = 1;
            }
            if ($isDefault === 1) {
                q('UPDATE customer_addresses SET is_default=0 WHERE user_id=?', [$uid]);
            }

            if ($id > 0) {
                $own = one('SELECT id FROM customer_addresses WHERE id=? AND user_id=?', [$id, $uid]);
                if (!$own) mobileJson(['ok' => false, 'error' => 'Address not found.'], 404);
                q(
                    'UPDATE customer_addresses SET label=?, recipient=?, phone=?, address=?, city=?, region=?, pin=?, is_default=? WHERE id=? AND user_id=?',
                    [$label, $recipient, $phone, $address, $city, $region, $pin, $isDefault, $id, $uid]
                );
            } else {
                q(
                    'INSERT INTO customer_addresses(user_id, label, recipient, phone, address, city, region, pin, is_default) VALUES (?,?,?,?,?,?,?,?,?)',
                    [$uid, $label, $recipient, $phone, $address, $city, $region, $pin, $isDefault]
                );
            }
            mobileJson(['ok' => true, 'addresses' => mobileUserAddresses($uid), 'message' => 'Address saved.']);
        }

        case 'address_default': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $id = max(0, (int)($b['id'] ?? 0));
            $own = one('SELECT id FROM customer_addresses WHERE id=? AND user_id=?', [$id, $uid]);
            if (!$own) mobileJson(['ok' => false, 'error' => 'Address not found.'], 404);
            q('UPDATE customer_addresses SET is_default=0 WHERE user_id=?', [$uid]);
            q('UPDATE customer_addresses SET is_default=1 WHERE id=? AND user_id=?', [$id, $uid]);
            mobileJson(['ok' => true, 'addresses' => mobileUserAddresses($uid), 'message' => 'Default address updated.']);
        }

        case 'address_delete': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $id = max(0, (int)($b['id'] ?? 0));
            $own = one('SELECT id, is_default FROM customer_addresses WHERE id=? AND user_id=?', [$id, $uid]);
            if (!$own) mobileJson(['ok' => false, 'error' => 'Address not found.'], 404);
            q('DELETE FROM customer_addresses WHERE id=? AND user_id=?', [$id, $uid]);
            if (!empty($own['is_default'])) {
                $next = one('SELECT id FROM customer_addresses WHERE user_id=? ORDER BY id ASC LIMIT 1', [$uid]);
                if ($next) {
                    q('UPDATE customer_addresses SET is_default=1 WHERE id=?', [(int)$next['id']]);
                }
            }
            mobileJson(['ok' => true, 'addresses' => mobileUserAddresses($uid), 'message' => 'Address removed.']);
        }

        case 'tickets': {
            $u = mobileRequireUser();
            $rows = supportUserTickets($u);
            $out = array_map(fn($t) => [
                'id' => (int)$t['id'],
                'ticketNumber' => (string)$t['ticket_number'],
                'orderNumber' => (string)($t['order_number'] ?? ''),
                'subject' => (string)$t['subject'],
                'status' => (string)($t['status'] ?? 'open'),
                'statusLabel' => supportStatusLabel((string)($t['status'] ?? 'open')),
                'replyCount' => (int)($t['reply_count'] ?? 0),
                'createdAt' => (string)($t['created_at'] ?? ''),
                'updatedAt' => (string)($t['updated_at'] ?? ''),
            ], $rows);
            mobileJson(['ok' => true, 'tickets' => $out]);
        }

        case 'ticket': {
            $u = mobileRequireUser();
            $number = trim((string)($_GET['number'] ?? ''));
            if ($number === '') mobileJson(['ok' => false, 'error' => 'Ticket number required.'], 400);
            $t = supportFindTicket($number);
            if (!$t || !supportCanAccessTicket($t, $u)) {
                mobileJson(['ok' => false, 'error' => 'Support ticket not found.'], 404);
            }
            mobileJson(['ok' => true, 'ticket' => mobileTicketDetailPayload($t)]);
        }

        case 'ticket_reply': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $b = mobileBody();
            $number = trim((string)($b['number'] ?? ''));
            $message = trim((string)($b['message'] ?? ''));
            if ($number === '' || $message === '') {
                mobileJson(['ok' => false, 'error' => 'Please enter your reply message.'], 400);
            }
            $t = supportFindTicket($number);
            if (!$t || !supportCanAccessTicket($t, $u)) {
                mobileJson(['ok' => false, 'error' => 'Support ticket not found.'], 404);
            }
            if (($t['status'] ?? '') === 'closed') {
                mobileJson(['ok' => false, 'error' => 'This ticket is closed. Please open a new support request.'], 400);
            }
            q(
                'INSERT INTO support_replies(ticket_id, sender_type, sender_name, message) VALUES (?,?,?,?)',
                [(int)$t['id'], 'customer', (string)$u['name'], substr($message, 0, 4000)]
            );
            q("UPDATE support_tickets SET status='open', updated_at=NOW() WHERE id=?", [(int)$t['id']]);
            foreach (all("SELECT id FROM users WHERE role='admin' AND active=1") as $adm) {
                notif((int)$adm['id'], null, 'Ticket reply: '.$t['ticket_number'], (string)$u['name'].': '.substr($message, 0, 100));
            }
            $fresh = supportFindTicket($number) ?: $t;
            mobileJson(['ok' => true, 'ticket' => mobileTicketDetailPayload($fresh)]);
        }

        case 'wishlist': {
            $u = mobileRequireUser();
            $rows = all('SELECT p.* FROM wishlist w JOIN products p ON p.id=w.product_id JOIN categories c ON c.id=p.category_id WHERE w.user_id=? AND p.active=1 AND c.active=1 ORDER BY p.id DESC', [(int)$u['id']]);
            $rMap = productRatingsMap(array_column($rows, 'id'));
            $wishIds = array_map(fn($r) => (int)$r['id'], $rows);
            $items = array_map(fn($p) => mobileProductSummary($p, $rMap, $wishIds), $rows);
            mobileJson(['ok' => true, 'products' => $items]);
        }

        case 'wishlist_toggle': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $b = mobileBody();
            $pid = max(0, (int)($b['productId'] ?? 0));
            if ($pid <= 0 || !product($pid)) mobileJson(['ok' => false, 'error' => 'Product not found.'], 404);
            $exists = one('SELECT product_id FROM wishlist WHERE user_id=? AND product_id=?', [(int)$u['id'], $pid]);
            if ($exists) {
                q('DELETE FROM wishlist WHERE user_id=? AND product_id=?', [(int)$u['id'], $pid]);
                mobileJson(['ok' => true, 'inWishlist' => false]);
            }
            q('INSERT INTO wishlist(user_id,product_id) VALUES (?,?)', [(int)$u['id'], $pid]);
            mobileJson(['ok' => true, 'inWishlist' => true]);
        }

        case 'cart': {
            $u = mobileRequireUser();
            mobileJson(['ok' => true, 'items' => mobileCartPayload((int)$u['id'])]);
        }

        case 'cart_add': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $pid = max(0, (int)($b['productId'] ?? 0));
            $sz = trim((string)($b['size'] ?? ''));
            $qty = max(1, min(20, (int)($b['quantity'] ?? 1)));
            $p = $pid > 0 ? product($pid) : null;
            if (!$p || $sz === '' || !in_array($sz, sizes($p), true)) {
                mobileJson(['ok' => false, 'error' => 'Product or size unavailable.'], 400);
            }
            $avail = productSizeAvailable($p, $sz);
            if ($avail <= 0) {
                mobileJson(['ok' => false, 'error' => 'This size is currently sold out.'], 400);
            }
            $items = dbCartLoad($uid);
            $key = $pid.'|'.$sz;
            $existingQty = (int)($items[$key]['qty'] ?? 0);
            $newQty = min(20, $avail, $existingQty + $qty);
            $items[$key] = ['id' => $pid, 'size' => $sz, 'qty' => $newQty];
            dbCartSave($uid, $items);
            mobileJson(['ok' => true, 'items' => mobileCartPayload($uid)]);
        }

        case 'cart_update': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $pid = max(0, (int)($b['productId'] ?? 0));
            $sz = trim((string)($b['size'] ?? ''));
            $qty = max(0, min(20, (int)($b['quantity'] ?? 0)));
            $items = dbCartLoad($uid);
            $key = $pid.'|'.$sz;
            if ($qty <= 0) {
                unset($items[$key]);
            } else {
                $p = $pid > 0 ? product($pid) : null;
                if (!$p || !in_array($sz, sizes($p), true)) {
                    unset($items[$key]);
                } else {
                    $avail = productSizeAvailable($p, $sz);
                    if ($avail <= 0) {
                        unset($items[$key]);
                    } else {
                        $items[$key] = ['id' => $pid, 'size' => $sz, 'qty' => min(20, $avail, $qty)];
                    }
                }
            }
            dbCartSave($uid, $items);
            mobileJson(['ok' => true, 'items' => mobileCartPayload($uid)]);
        }

        case 'cart_clear': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            dbCartSave((int)$u['id'], []);
            mobileJson(['ok' => true, 'items' => []]);
        }

        case 'cart_sync': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $uid = (int)$u['id'];
            $b = mobileBody();
            $incoming = is_array($b['items'] ?? null) ? $b['items'] : [];
            $dbItems = dbCartLoad($uid);
            $changed = false;
            foreach ($incoming as $it) {
                $pid = max(0, (int)($it['productId'] ?? 0));
                $sz = trim((string)($it['size'] ?? ''));
                $qty = max(1, min(20, (int)($it['quantity'] ?? 1)));
                if ($pid <= 0 || $sz === '') continue;
                $p = product($pid);
                if (!$p || !in_array($sz, sizes($p), true)) continue;
                $avail = productSizeAvailable($p, $sz);
                if ($avail <= 0) continue;
                $key = $pid.'|'.$sz;
                $merged = min(20, $avail, ((int)($dbItems[$key]['qty'] ?? 0)) + $qty);
                $dbItems[$key] = ['id' => $pid, 'size' => $sz, 'qty' => $merged];
                $changed = true;
            }
            if ($changed) {
                dbCartSave($uid, $dbItems);
            }
            mobileJson(['ok' => true, 'items' => mobileCartPayload($uid)]);
        }

        case 'orders': {
            $u = mobileRequireUser();
            $orders = all('SELECT * FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50', [(int)$u['id']]);
            $out = [];
            foreach ($orders as $o) {
                $oid = (int)$o['id'];
                $itemCount = (int)scalar('SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_id=?', [$oid]);
                $out[] = [
                    'id' => $oid,
                    'orderNumber' => (string)$o['order_number'],
                    'status' => (string)$o['status'],
                    'paymentStatus' => (string)($o['payment_status'] ?? 'unpaid'),
                    'paymentMethod' => normalizePaymentMethod((string)($o['payment_method'] ?? 'cod')),
                    'paymentMethodLabel' => paymentMethodLabel((string)($o['payment_method'] ?? 'cod')),
                    'subtotalPaise' => (int)$o['subtotal_paise'],
                    'shippingPaise' => (int)$o['shipping_paise'],
                    'totalPaise' => (int)$o['total_paise'],
                    'itemCount' => $itemCount,
                    'createdAt' => (string)$o['created_at'],
                ];
            }
            mobileJson(['ok' => true, 'orders' => $out]);
        }

        case 'order': {
            $number = trim((string)($_GET['number'] ?? ''));
            if ($number === '') mobileJson(['ok' => false, 'error' => 'Order number required.'], 400);
            $u = mobileUser();
            $o = one('SELECT * FROM orders WHERE order_number=?', [$number]);
            if (!$o) mobileJson(['ok' => false, 'error' => 'Order not found.'], 404);
            if ($u && (int)$o['user_id'] !== (int)$u['id'] && ($u['role'] ?? '') !== 'admin') {
                mobileJson(['ok' => false, 'error' => 'Order not found.'], 404);
            }
            $items = all('SELECT product_id, product_name, sku, size, quantity, price_paise FROM order_items WHERE order_id=?', [(int)$o['id']]);
            $itemOut = array_map(fn($it) => [
                'productId' => (int)$it['product_id'],
                'name' => (string)$it['product_name'],
                'sku' => (string)$it['sku'],
                'size' => (string)$it['size'],
                'quantity' => (int)$it['quantity'],
                'pricePaise' => (int)$it['price_paise'],
            ], $items);
            mobileJson([
                'ok' => true,
                'order' => [
                    'id' => (int)$o['id'],
                    'orderNumber' => (string)$o['order_number'],
                    'status' => (string)$o['status'],
                    'paymentStatus' => (string)($o['payment_status'] ?? 'unpaid'),
                    'paymentMethod' => normalizePaymentMethod((string)($o['payment_method'] ?? 'cod')),
                    'paymentMethodLabel' => paymentMethodLabel((string)($o['payment_method'] ?? 'cod')),
                    'customerName' => (string)$o['customer_name'],
                    'email' => (string)$o['email'],
                    'phone' => (string)$o['phone'],
                    'address' => (string)$o['address'],
                    'subtotalPaise' => (int)$o['subtotal_paise'],
                    'shippingPaise' => (int)$o['shipping_paise'],
                    'totalPaise' => (int)$o['total_paise'],
                    'createdAt' => (string)$o['created_at'],
                    'items' => $itemOut,
                ],
            ]);
        }

        case 'checkout': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $u = mobileUser();
            $name = trim((string)($b['name'] ?? ($u['name'] ?? '')));
            $email = strtolower(trim((string)($b['email'] ?? ($u['email'] ?? ''))));
            $phone = trim((string)($b['phone'] ?? ''));
            $address = trim((string)($b['address'] ?? ''));
            $city = trim((string)($b['city'] ?? ''));
            $state = trim((string)($b['state'] ?? ''));
            $pin = trim((string)($b['pin'] ?? ''));
            $reqItems = $b['items'] ?? [];

            $phoneDigits = preg_replace('/\D/', '', $phone);
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[+0-9() -]{7,32}$/D', $phone) || strlen($phoneDigits) < 7 || strlen($phoneDigits) > 15) {
                mobileJson(['ok' => false, 'error' => 'Please enter valid name, email, and phone number (7–15 digits).'], 400);
            }
            if ($address === '' || $city === '' || !preg_match('/^[1-9][0-9]{5}$/D', $pin)) {
                mobileJson(['ok' => false, 'error' => 'Please enter a valid street address, city, and 6-digit PIN code.'], 400);
            }
            if (!is_array($reqItems) || empty($reqItems)) {
                mobileJson(['ok' => false, 'error' => 'Your shopping bag is empty.'], 400);
            }

            global $db;
            $db->beginTransaction();
            try {
                $subtotal = 0;
                $validated = [];
                foreach ($reqItems as $it) {
                    $pid = max(0, (int)($it['productId'] ?? 0));
                    $qty = max(1, min(20, (int)($it['quantity'] ?? 1)));
                    $size = trim((string)($it['size'] ?? ''));
                    $p = product($pid, true);
                    if (!$p) throw new RuntimeException('One of the items is no longer available.');
                    $avail = productSizeAvailable($p, $size);
                    if ($qty > $avail) throw new RuntimeException('Insufficient stock for '.$p['name'].' ('.$size.').');
                    $subtotal += (int)$p['price_paise'] * $qty;
                    $validated[] = ['product' => $p, 'size' => $size, 'qty' => $qty];
                }

                $shippingBase = (int)setting('shipping_paise', '9900');
                $freeOver = (int)setting('free_shipping_paise', '199900');
                $shipping = ($subtotal >= $freeOver && $freeOver > 0) ? 0 : $shippingBase;
                $total = $subtotal + $shipping;

                $fullAddr = trim($address.', '.$city.($state !== '' ? ', '.$state : '').' - '.$pin);
                $number = 'ZZ-'.strtoupper(bin2hex(random_bytes(6)));
                $token = bin2hex(random_bytes(16));
                $uid = $u ? (int)$u['id'] : null;

                ensurePaymentMethodSchema();
                $rawPayMethod = strtolower(trim((string)($b['paymentMethod'] ?? 'cod')));
                $payMethod = normalizePaymentMethod($rawPayMethod);
                if (!paymentMethodEnabled($rawPayMethod)) {
                    $db->rollBack();
                    mobileJson(['ok' => false, 'error' => 'Selected payment method is not available yet. Please choose Cash on Delivery.'], 400);
                }
                $payLabel = paymentMethodLabel($payMethod);
                q('INSERT INTO orders(user_id,order_number,checkout_token,customer_name,email,phone,address,subtotal_paise,shipping_paise,total_paise,payment_method) VALUES (?,?,?,?,?,?,?,?,?,?,?)', [
                    $uid, $number, $token, $name, $email, $phone, $fullAddr, $subtotal, $shipping, $total, $payMethod
                ]);
                $oid = (int)$db->lastInsertId();

                foreach ($validated as $v) {
                    $p = $v['product'];
                    q('INSERT INTO order_items(order_id,product_id,product_name,sku,size,quantity,price_paise) VALUES (?,?,?,?,?,?,?)', [
                        $oid, (int)$p['id'], (string)$p['name'], (string)$p['sku'], (string)$v['size'], (int)$v['qty'], (int)$p['price_paise']
                    ]);
                    decrementSizeStock((int)$p['id'], (string)$v['size'], (int)$v['qty']);
                }

                if ($uid) {
                    notif($uid, $oid, 'Order received: '.$number, 'Your '.$payLabel.' order of '.money($total).' has been placed'.($payMethod==='cod'?'':' (payment pending — online gateway will be enabled soon)').'. Order number: '.$number.'.');
                }
                foreach (all("SELECT id FROM users WHERE role='admin' AND active=1") as $adm) {
                    notif((int)$adm['id'], $oid, 'New mobile order: '.$number, $name.' placed a '.$payLabel.' order of '.money($total).'.');
                }

                $db->commit();
                if ($uid && empty($b['isBuyNow'])) {
                    dbCartSave($uid, []);
                }
                mobileJson([
                    'ok' => true,
                    'orderNumber' => $number,
                    'subtotalPaise' => $subtotal,
                    'shippingPaise' => $shipping,
                    'totalPaise' => $total,
                    'paymentMethod' => $payMethod,
                    'paymentMethodLabel' => $payLabel,
                ]);
            } catch (Throwable $txErr) {
                $db->rollBack();
                throw $txErr;
            }
        }

        case 'notifications': {
            $u = mobileRequireUser();
            $ns = all('SELECT n.*, o.order_number, o.user_id AS order_user_id FROM notifications n LEFT JOIN orders o ON o.id=n.order_id WHERE n.user_id=? ORDER BY n.id DESC LIMIT 60', [(int)$u['id']]);
            $out = [];
            foreach ($ns as $n) {
                $target = notificationTarget($n, $u, false);
                $ordNum = (string)($n['order_number'] ?? '');
                if ($ordNum === '' && preg_match('/\b(ZZ-[A-Z0-9]{6,20})\b/', (string)$n['title'].' '.(string)$n['message'], $om)) {
                    $ordNum = $om[1];
                }
                $out[] = [
                    'id' => (int)$n['id'],
                    'title' => (string)$n['title'],
                    'message' => (string)$n['message'],
                    'isRead' => !empty($n['read_at']),
                    'createdAt' => (string)$n['created_at'],
                    'targetLabel' => (string)$target['label'],
                    'orderNumber' => $ordNum,
                ];
            }
            mobileJson(['ok' => true, 'notifications' => $out, 'unreadCount' => unread((int)$u['id'])]);
        }

        case 'notification_read': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            $b = mobileBody();
            $nid = max(0, (int)($b['id'] ?? 0));
            if ($nid > 0) {
                q('UPDATE notifications SET read_at=COALESCE(read_at, NOW()) WHERE id=? AND user_id=?', [$nid, (int)$u['id']]);
            }
            mobileJson(['ok' => true, 'unreadCount' => unread((int)$u['id'])]);
        }

        case 'notifications_read_all': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $u = mobileRequireUser();
            q('UPDATE notifications SET read_at=COALESCE(read_at, NOW()) WHERE user_id=? AND read_at IS NULL', [(int)$u['id']]);
            mobileJson(['ok' => true, 'unreadCount' => 0]);
        }

        case 'contact': {
            if ($method !== 'POST') mobileJson(['ok' => false, 'error' => 'POST required.'], 405);
            $b = mobileBody();
            $u = mobileUser();
            $name = trim((string)($b['name'] ?? ($u['name'] ?? '')));
            $email = strtolower(trim((string)($b['email'] ?? ($u['email'] ?? ''))));
            $orderNumber = substr(trim((string)($b['orderNumber'] ?? '')), 0, 40);
            $subject = trim((string)($b['subject'] ?? 'App Support Request'));
            $message = trim((string)($b['message'] ?? ''));
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
                mobileJson(['ok' => false, 'error' => 'Please fill in your name, email, and message.'], 400);
            }
            global $db;
            $ticketNo = supportGenerateNumber();
            q(
                "INSERT INTO support_tickets(ticket_number,user_id,name,email,order_number,subject,status) VALUES (?,?,?,?,?,?,'open')",
                [$ticketNo, $u ? (int)$u['id'] : null, substr($name, 0, 120), $email, $orderNumber, substr($subject ?: 'App Support Request', 0, 160)]
            );
            $tid = (int)$db->lastInsertId();
            q(
                "INSERT INTO support_replies(ticket_id,sender_type,sender_name,message) VALUES (?,'customer',?,?)",
                [$tid, substr($name, 0, 120), substr($message, 0, 4000)]
            );
            foreach (all("SELECT id FROM users WHERE role='admin' AND active=1") as $adm) {
                notif((int)$adm['id'], null, 'New support ticket: '.$ticketNo, $name.': '.substr($subject ?: 'App Support Request', 0, 100));
            }
            mobileJson(['ok' => true, 'ticketNumber' => $ticketNo, 'message' => 'Support request received. Ticket: '.$ticketNo]);
        }

        default:
            mobileJson(['ok' => false, 'error' => 'Unknown action.'], 400);
    }
} catch (Throwable $e) {
    mobileJson(['ok' => false, 'error' => safeError($e)], $e instanceof RuntimeException ? 400 : 500);
}
