@php
    use App\Support\QuaTetCartDiscount;
    use App\Support\QuaTetCartSession;

    $allCombos = config('data.combo');
    $quaTetByCode = collect(config('data.qua_tet', []))->keyBy('code')->all();
    $quaTetDiscountTiers = QuaTetCartDiscount::tiers();
    $quaTetDiscountDisplayLines = config('data.qua_tet_cart_discount_display', []);
    $comboCode = request()->query('combo_code');
    $productSlug = request()->query('product_slug');
    $cartType = request()->query('cart_type');
    $quaTetSession = QuaTetCartSession::items();
    if ($cartType === 'qua_tet' && $quaTetSession !== []) {
        QuaTetCartSession::touch();
    }
    if ($cartType === null && $comboCode) {
        $cartType = 'combo';
    } elseif ($cartType === null && $productSlug) {
        $cartType = 'product';
    } elseif ($cartType === null && count($quaTetSession) > 0) {
        $cartType = 'qua_tet';
    }
    $cartCombos = $allCombos;
    $isProductCart = false;
    $isQuaTetCart = false;
    $totalQuaTetQty = 0;
    $quaTetDiscountPercent = 0;

    if ($comboCode) {
        $filtered = collect($allCombos)->filter(fn($combo) => ($combo['code'] ?? '') === $comboCode);
        if ($filtered->isNotEmpty()) {
            $cartCombos = $filtered->all();
        }
    }

    if ($cartType === 'qua_tet' && count($quaTetSession) > 0) {
        $isQuaTetCart = true;
        $totalQuaTetQty = (int) collect($quaTetSession)->sum(fn($qty) => max(1, min(999, (int) $qty)));
        $quaTetDiscountPercent = QuaTetCartDiscount::percentForQuantity($totalQuaTetQty);
        $cartCombos = [];
        foreach ($quaTetSession as $code => $lineQty) {
            if (! isset($quaTetByCode[$code])) {
                continue;
            }
            $lineQty = max(1, min(999, (int) $lineQty));
            $line = QuaTetCartDiscount::applyToLine($quaTetByCode[$code], $totalQuaTetQty);
            $line['quantity'] = $lineQty;
            $cartCombos[$code] = $line;
        }
    } elseif ($cartType === 'qua_tet') {
        $isQuaTetCart = true;
        $cartCombos = [];
    }

    if ($comboCode === 'combo_2' && isset($cartCombos['combo_2'], $allCombos['combo_1'])) {
        $comboOne = $allCombos['combo_1'];
        $cartCombos['combo_1'] = array_merge($comboOne, [
            'included_in_combo_2' => true,
            'list_price' => (int) $comboOne['price'],
            'price' => 0,
        ]);
    }

    $productCart = session('product_cart', []);
    // Combo URLs represent a separate checkout flow. Only load the session
    // product cart when this request is not explicitly opening a combo cart.
    if (
        $cartType !== 'combo' &&
        $cartType !== 'qua_tet' &&
        empty($comboCode) &&
        is_array($productCart) &&
        count($productCart) > 0
    ) {
        $productItems = [];
        foreach ($productCart as $slug => $quantity) {
            $product = collect(config('data.config_product.categories.ruou_vang.products', []))->firstWhere(
                'slug',
                $slug,
            );
            if (!is_array($product)) {
                continue;
            }
            $productCode = 'product_' . $product['slug'];
            $productItems[$productCode] = [
                'code' => $productCode,
                'name' => $product['name'],
                'description' => $product['details'] ?? '',
                'price' => (int) $product['price'],
                'original_price' => (int) $product['original_price'],
                'image' => $product['image'],
                'quantity' => min(99, max(1, (int) $quantity)),
            ];
        }
        if (count($productItems) > 0) {
            $cartCombos = $productItems;
            $comboPicker = [];
            $crossSellKey = null;
            $crossSell = null;
            $isProductCart = true;
        }
    }

    $formatPrice = function (int $amount): string {
        return number_format($amount, 0, ',', '.') . ' ' . config('data.currency', 'VNĐ');
    };

    $defaultFormType = 'combo_cart';
    if ($isQuaTetCart && count($cartCombos) > 0) {
        $defaultFormType = count($cartCombos) === 1 ? (string) array_key_first($cartCombos) : 'qua_tet_cart';
    } elseif (!empty($comboCode) && isset($allCombos[$comboCode])) {
        $defaultFormType = $comboCode;
    } elseif (count($cartCombos) === 1 && !$isQuaTetCart) {
        $defaultFormType = array_key_first($cartCombos);
    }
    $comboPicker = [];
    if ($cartType === 'product' && !$isProductCart) {
        $cartCombos = [];
    } elseif (empty($comboCode) && $cartType !== 'qua_tet' && !$isProductCart) {
        $cartCombos = [];
        $comboPicker = $allCombos;
    }

    $crossSellKey = null;
    $crossSell = null;
    if ($comboCode === 'combo_1' && isset($allCombos['combo_2'])) {
        $crossSellKey = 'combo_2';
        $crossSell = $allCombos['combo_2'];
    }

    $cartSubtotal = collect($cartCombos)->sum(function ($item) {
        return (int) ($item['price'] ?? 0) * max(1, (int) ($item['quantity'] ?? 1));
    });
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Giỏ hàng - The Best Wine</title>
    <link rel="icon" type="image/png" href="/assets/uploads/favicon.png">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#8C1C2C',
                        secondary: '#D4AF37'
                    },
                    fontFamily: {
                        playfair: ['Playfair Display', 'serif'],
                    }
                }
            }
        }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .font-playfair {
            font-family: 'Playfair Display', serif;
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">
    <header class="bg-white shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-20">
            <a href="/" class="flex items-center gap-3">
                <img src="/assets/uploads/logo.png" alt="The Best Wine" class="h-14 w-auto">
            </a>
            <a href="/" class="text-primary font-medium hover:text-primary/80 inline-flex items-center gap-2">
                <i class="ri-arrow-left-line"></i> Quay lại trang chủ
            </a>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="font-playfair text-3xl md:text-4xl font-bold text-gray-900 mb-2">Giỏ hàng</h1>
        <p class="text-gray-600 mb-8">
            @if ($isProductCart || $cartType === 'product')
                Sản phẩm bạn chọn trong giỏ hàng.
                <a id="buy-more-products" href="{{ route('ruou-vang') }}"
                    class="ml-2 font-semibold text-primary hover:underline">Mua thêm sản phẩm</a>
            @elseif ($isQuaTetCart)
                Giỏ quà Tết của bạn ({{ count($cartCombos) }} mẫu, {{ $totalQuaTetQty }} hộp).
                <span id="qua-tet-active-discount" class="block text-sm font-semibold text-[#0E5E22] mt-1">Đang áp dụng:
                    giảm {{ $quaTetDiscountPercent }}% cho {{ $totalQuaTetQty }} hộp</span>
                <span class="block text-xs text-gray-500 mt-1">Giỏ quà Tết được giữ tối đa 1 giờ (tính từ lần thêm/sửa gần nhất).</span>
            @elseif ($comboCode && count($cartCombos) === 1)
                Combo bạn chọn từ trang chủ.
            @else
                Chọn số lượng và đặt hàng combo ưu đãi.
            @endif
        </p>
        @if (count($cartCombos) > 0)
            <div class="grid lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-md overflow-hidden">

                        <div
                            class="hidden sm:grid grid-cols-12 gap-4 px-6 py-4 bg-gray-50 text-sm font-semibold text-gray-600 border-b">
                            <span class="col-span-6">Sản phẩm</span>
                            <span class="col-span-2 text-center">Đơn giá</span>
                            <span class="col-span-2 text-center">Số lượng</span>
                            <span class="col-span-2 text-right">Thành tiền</span>
                        </div>

                        <ul class="divide-y divide-gray-100" id="cart-items">
                            @foreach ($cartCombos as $key => $combo)
                                @php
                                    $isIncluded = !empty($combo['included_in_combo_2']);
                                    $listPrice = (int) ($combo['list_price'] ?? $combo['price']);
                                    $linePrice = (int) $combo['price'];
                                    $isProduct = str_starts_with((string) $key, 'product_');
                                    $isQuaTet = str_starts_with((string) $key, 'qua_tet_');
                                    $originalPrice =
                                        (int) ($combo['original_price'] ?? ($combo['list_price'] ?? $linePrice));
                                    $showListPrice = $isProduct || ($isQuaTet && $originalPrice > $linePrice);
                                    $rowComboKey = $isIncluded ? 'combo_1' : $key;
                                @endphp
                                @if ($isIncluded)
                                    <li class="px-4 sm:px-6 py-3 border-t border-gray-100 bg-red-50/40">
                                        <p class="text-sm sm:text-base font-semibold text-[#0E5E22]">
                                            Tặng kèm trong Siêu combo 2026
                                        </p>
                                    </li>
                                @endif
                                <li class="p-4 sm:p-6 cart-row {{ $isIncluded ? 'cart-row-included bg-gray-50/60' : '' }} {{ $isQuaTet ? 'cart-row-qua-tet' : '' }}"
                                    data-combo-key="{{ $rowComboKey }}" data-price="{{ $linePrice }}"
                                    @if ($isQuaTet) data-qua-tet-code="{{ $key }}" @endif
                                    @if ($isQuaTet) data-qua-tet-list-price="{{ $originalPrice }}" data-list-price="{{ $originalPrice }}" @elseif ($showListPrice && $originalPrice > $linePrice) data-list-price="{{ $originalPrice }}" @endif
                                    @if ($isIncluded) data-list-price="{{ $listPrice }}" @endif
                                    @if (!$isIncluded && ($combo['code'] ?? $key) === 'combo_2') data-primary-combo="combo_2" @endif
                                    @if ($isIncluded) data-included="1" @endif>
                                    <div class="grid sm:grid-cols-12 gap-4 items-center">
                                        <div class="sm:col-span-6 flex gap-4">
                                            <img src="{{ asset($combo['image']) }}" alt="{{ $combo['name'] }}"
                                                class=" {{ $isProduct ? 'w-full h-full max-w-[100px]' : ' max-w-[200px] w-28 h-24' }} object-cover rounded-xl flex-shrink-0">
                                            <div>
                                                @php
                                                    $comboLabel = 'Combo';
                                                    $rowCode = (string) ($combo['code'] ?? $key);
                                                    if (str_starts_with($rowCode, 'qua_tet_')) {
                                                        $comboLabel = 'Quà Tết';
                                                    } elseif (preg_match('/combo_(\d+)/', $rowCode, $m)) {
                                                        $comboLabel = 'Combo ' . $m[1];
                                                    }
                                                @endphp
                                                <span
                                                    class="inline-flex items-center gap-1.5 text-xs font-semibold uppercase tracking-wide text-primary bg-primary/10 px-2.5 py-1 rounded-full mb-1.5">
                                                    <i class="ri-gift-2-line text-sm" aria-hidden="true"></i>
                                                    {{ $comboLabel }}
                                                </span>
                                                @if ($isQuaTet)
                                                    <span
                                                        class="qua-tet-discount-badge inline-flex items-center text-xs font-bold text-white bg-[#0E5E22] px-2 py-0.5 rounded-full mb-1.5 ml-1">
                                                        -{{ $quaTetDiscountPercent }}%
                                                    </span>
                                                @endif
                                                <h2 class="font-semibold text-gray-900">{{ $combo['name'] }}</h2>
                                                <p class="text-sm text-gray-500 mt-1">{!! $combo['description'] ?? '' !!}</p>
                                                @if ($isIncluded)
                                                    <p class="text-sm text-gray-600 mt-2 sm:hidden font-medium">
                                                        <span
                                                            class="line-through text-gray-400 included-list-total-strike">{{ $formatPrice($listPrice) }}</span>
                                                        <span
                                                            class="text-primary font-bold ml-1">{{ $formatPrice(0) }}</span>
                                                        <span class="text-gray-500"> · SL tặng: <span
                                                                class="included-qty">1</span></span>
                                                    </p>
                                                @else
                                                    <p
                                                        class="text-sm text-gray-600 mt-2 sm:hidden line-total-mobile font-medium">
                                                        @if ($isQuaTet)
                                                            <span
                                                                class="mobile-list-unit block text-xs font-normal text-gray-400 line-through">{{ $formatPrice($originalPrice) }}</span>
                                                            <span
                                                                class="current-line-mobile">{{ $formatPrice($linePrice) }}
                                                                × 1</span>
                                                        @elseif ($showListPrice && $originalPrice > $linePrice)
                                                            <span
                                                                class="block text-xs font-normal text-gray-400 line-through">{{ $formatPrice($originalPrice) }}</span>
                                                            <span
                                                                class="current-line-mobile">{{ $formatPrice($linePrice) }}
                                                                × 1</span>
                                                        @else
                                                            {{ $formatPrice($linePrice) }} × 1
                                                        @endif
                                                    </p>
                                                @endif
                                            </div>
                                        </div>
                                        @if ($isIncluded)
                                            <p
                                                class="hidden sm:block sm:col-span-2 text-center font-medium text-gray-800 unit-price">
                                                <span
                                                    class="block line-through text-gray-400 text-sm included-list-total-strike">{{ $formatPrice($listPrice) }}</span>
                                                <span class="block text-primary font-bold">{{ $formatPrice(0) }}</span>
                                            </p>
                                            <div class="sm:col-span-2 flex justify-center">
                                                <span class="text-gray-600 font-medium included-qty">1</span>
                                            </div>
                                            <p class="sm:col-span-2 text-right font-bold text-primary line-total">
                                                <span
                                                    class="block line-through text-gray-400 text-sm font-normal included-list-total-strike">{{ $formatPrice($listPrice) }}</span>
                                                <span class="block">{{ $formatPrice(0) }}</span>
                                            </p>
                                        @else
                                            <p
                                                class="hidden sm:block sm:col-span-2 text-center font-medium text-gray-800 unit-price">
                                                @if ($isQuaTet)
                                                    <span
                                                        class="unit-price-list block text-xs font-normal text-gray-400 line-through">{{ $formatPrice($originalPrice) }}</span>
                                                    <span
                                                        class="unit-price-sale block">{{ $formatPrice($linePrice) }}</span>
                                                @elseif ($showListPrice && $originalPrice > $linePrice)
                                                    <span
                                                        class="block text-xs font-normal text-gray-400 line-through">{{ $formatPrice($originalPrice) }}</span>
                                                    <span class="block">{{ $formatPrice($linePrice) }}</span>
                                                @else
                                                    {{ $formatPrice($linePrice) }}
                                                @endif
                                            </p>
                                            <div class="sm:col-span-2 flex justify-center">
                                                <div
                                                    class="inline-flex items-center border border-gray-200 rounded-lg ">
                                                    <button type="button"
                                                        class="qty-minus w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-100"
                                                        aria-label="Giảm số lượng">
                                                        <i class="ri-subtract-line text-lg"></i>
                                                    </button>
                                                    <input type="number"
                                                        class="qty-input w-12 h-10 text-center border-x border-gray-200 text-gray-900 font-medium [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none"
                                                        value="{{ max(1, (int) ($combo['quantity'] ?? 1)) }}"
                                                        min="1" max="{{ $isQuaTet ? 999 : 99 }}"
                                                        aria-label="Số lượng">
                                                    <button type="button"
                                                        class="qty-plus w-10 h-10 flex items-center justify-center text-gray-600 hover:bg-gray-100"
                                                        aria-label="Tăng số lượng">
                                                        <i class="ri-add-line text-lg"></i>
                                                    </button>
                                                </div>
                                                @if (str_starts_with((string) $key, 'product_'))
                                                    <button type="button"
                                                        class="remove-product ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-red-600 hover:bg-red-50"
                                                        aria-label="Xóa {{ $combo['name'] }} khỏi giỏ hàng"
                                                        title="Xóa sản phẩm">
                                                        <i class="ri-delete-bin-line text-lg" aria-hidden="true"></i>
                                                    </button>
                                                @elseif ($isQuaTet)
                                                    <button type="button"
                                                        class="remove-qua-tet ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-red-600 hover:bg-red-50"
                                                        aria-label="Xóa {{ $combo['name'] }} khỏi giỏ hàng"
                                                        title="Xóa hộp quà">
                                                        <i class="ri-delete-bin-line text-lg" aria-hidden="true"></i>
                                                    </button>
                                                @else
                                                    <a href="{{ route('gio-hang', ['cart_type' => 'combo']) }}"
                                                        class="ml-2 inline-flex h-10 w-10 items-center justify-center rounded-lg text-red-600 hover:bg-red-50"
                                                        aria-label="Xóa combo khỏi giỏ hàng" title="Xóa combo">
                                                        <i class="ri-delete-bin-line text-lg" aria-hidden="true"></i>
                                                    </a>
                                                @endif
                                            </div>
                                            <p class="sm:col-span-2 text-right font-bold text-primary line-total">
                                                {{ $formatPrice($linePrice * max(1, (int) ($combo['quantity'] ?? 1))) }}
                                            </p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                            @foreach ($comboPicker as $pickerKey => $pickerCombo)
                                @php
                                    $pickerLabel = 'Combo';
                                    if (
                                        preg_match('/combo_(\d+)/', (string) ($pickerCombo['code'] ?? $pickerKey), $pm)
                                    ) {
                                        $pickerLabel = 'Combo ' . $pm[1];
                                    }
                                    $pickerCode = $pickerCombo['code'] ?? $pickerKey;
                                @endphp
                                <li
                                    class="p-4 sm:p-6 border-t border-gray-100 bg-gradient-to-br from-red-50/80 to-white">
                                    <div class="flex flex-row items-start gap-3 sm:items-center sm:gap-4">
                                        <a href="{{ route('gio-hang', ['combo_code' => $pickerCode]) }}"
                                            class="flex-shrink-0 block w-24 h-24 sm:w-36 sm:h-36 rounded-xl overflow-hidden border border-gray-100 bg-white">
                                            <img src="{{ asset($pickerCombo['image']) }}"
                                                alt="{{ $pickerCombo['name'] }}" class="w-full h-full object-cover">
                                        </a>
                                        <div class="flex-1 min-w-0">
                                            <span
                                                class="inline-flex items-center gap-1 text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-primary bg-primary/10 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full mb-1 sm:mb-2">
                                                <i class="ri-gift-2-line text-sm" aria-hidden="true"></i>
                                                {{ $pickerLabel }}
                                            </span>
                                            <p
                                                class="font-semibold text-sm sm:text-base text-gray-900 leading-snug line-clamp-2">
                                                {{ $pickerCombo['name'] }}
                                            </p>
                                            <p
                                                class="text-xs sm:text-sm text-gray-600 mt-0.5 line-clamp-1 hidden sm:block">
                                                {{ $pickerCombo['description'] ?? '' }}
                                            </p>
                                            <p class="text-sm sm:text-base font-bold text-primary mt-1 sm:mt-2">
                                                {{ $formatPrice((int) $pickerCombo['price']) }}
                                            </p>
                                            <a href="{{ route('gio-hang', ['combo_code' => $pickerCode]) }}"
                                                class="mt-2 sm:mt-3 inline-flex items-center justify-center bg-[#990e06] hover:bg-[#7a0b05] text-white px-4 py-2 sm:px-6 sm:py-2.5 rounded-full font-semibold text-xs sm:text-sm uppercase">
                                                Mua ngay
                                            </a>
                                        </div>
                                    </div>
                                </li>
                            @endforeach
                            @if ($crossSell)
                                <li
                                    class="p-4 sm:p-6 border-t border-gray-100 bg-gradient-to-br from-red-50/80 to-white">
                                    <h2 class="font-playfair text-2xl font-bold text-gray-900 mb-2">
                                        {{ $crossSellKey === 'combo_2' ? 'Siêu Combo 2026' : 'Combo 6 CHAI VANG NHẬP KHẨU CHÍNH HÃNG' }}
                                    </h2>
                                    <div class="flex flex-row items-start gap-3 sm:items-center sm:gap-4">
                                        <a href="{{ route('gio-hang', ['combo_code' => $crossSell['code'] ?? $crossSellKey]) }}"
                                            class="flex-shrink-0 block w-full h-full sm:w-36 sm:h-36 rounded-xl overflow-hidden border border-gray-100 bg-white">
                                            <img src="{{ asset($crossSell['image']) }}"
                                                alt="{{ $crossSell['name'] }}" class="w-full h-full object-cover">
                                        </a>
                                        <div class="flex-1 min-w-0">
                                            <span
                                                class="inline-flex items-center gap-1 text-[10px] sm:text-xs font-semibold uppercase tracking-wide text-primary bg-primary/10 px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-full mb-1 sm:mb-2">
                                                <i class="ri-gift-2-line text-sm" aria-hidden="true"></i>
                                                Combo {{ $crossSellKey === 'combo_2' ? '2' : '1' }}
                                            </span>
                                            <p
                                                class="font-semibold text-sm sm:text-base text-gray-900 leading-snug line-clamp-2">
                                                {{ $crossSell['name'] }}
                                            </p>
                                            <p
                                                class="text-xs sm:text-sm text-gray-600 mt-0.5 line-clamp-1 hidden sm:block">
                                                {{ $crossSell['description'] ?? '' }}
                                            </p>
                                            <p class="text-sm sm:text-base font-bold text-primary mt-1 sm:mt-2">
                                                {{ $formatPrice((int) $crossSell['price']) }}
                                            </p>
                                            <a href="{{ route('gio-hang', ['combo_code' => $crossSell['code'] ?? $crossSellKey]) }}"
                                                class="mt-2 sm:mt-3 inline-flex items-center justify-center bg-[#990e06] hover:bg-[#7a0b05] text-white px-4 py-2 sm:px-6 sm:py-2.5 rounded-full font-semibold text-xs sm:text-sm uppercase">
                                                Mua ngay
                                            </a>
                                        </div>
                                    </div>
                                </li>
                            @endif
                        </ul>
                    </div>
                    @if ($isQuaTetCart)
                        <div class="mt-6 rounded-2xl border border-gray-100 bg-white p-5 sm:p-6 shadow-md">
                            <h2 class="font-playfair text-lg sm:text-xl font-bold text-gray-900 mb-3">
                                Chính sách ưu đãi khi mua quà Tết
                            </h2>
                            <p class="text-sm text-gray-600 mb-4">
                                Mức giảm áp dụng cho <strong>toàn bộ số hộp</strong> trong một lần đặt hàng trên trang
                                này.
                            </p>
                            <ul class="space-y-1.5 text-sm sm:text-base font-semibold uppercase tracking-wide text-[#0E5E22] leading-snug">
                                @foreach ($quaTetDiscountDisplayLines as $discountLine)
                                    <li>{{ $discountLine }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ url('/qua-tet') }}#product"
                                class="mt-6 inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full border-2 border-[#1877b6] bg-[#1877b6] px-6 py-3 text-sm sm:text-base font-bold uppercase tracking-wide text-white transition hover:bg-[#1569a0] hover:border-[#1569a0] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1877b6]">
                                <i class="ri-arrow-left-line text-lg" aria-hidden="true"></i>
                                Tiếp tục xem thêm sản phẩm
                            </a>
                        </div>
                    @endif
                </div>

                @if (!empty($comboCode) || $isQuaTetCart || $isProductCart)
                    <aside class="lg:col-span-1">
                        <div class="bg-white rounded-2xl shadow-md p-6 sticky top-28">
                            <h2 class="font-playfair text-xl font-bold text-gray-900 mb-4">Tóm tắt đơn hàng</h2>
                            <div class="flex justify-between text-gray-600 mb-2">
                                <span>Tạm tính</span>
                                <span id="subtotal">{{ $formatPrice($cartSubtotal) }}</span>
                            </div>
                            @if ($isQuaTetCart)
                                <div class="flex justify-between text-sm text-[#0E5E22] font-medium mb-2">
                                    <span>Ưu đãi quà Tết</span>
                                    <span id="qua-tet-discount-percent">Giảm {{ $quaTetDiscountPercent }}%</span>
                                </div>
                            @endif
                            <div class="flex justify-between text-gray-600 mb-2">
                                <span>Phí vận chuyển</span>
                                <span class="text-[#0E5E22] font-medium">Miễn phí</span>
                            </div>
                            <div
                                class="flex justify-between text-lg font-bold text-gray-900 border-t border-gray-100 pt-4 mt-4">
                                <span>Tổng cộng</span>
                                <span class="text-primary" id="grand-total">{{ $formatPrice($cartSubtotal) }}</span>
                            </div>
                            <button type="button" id="btn-open-order" @disabled(count($cartCombos) === 0)
                                class="mt-6 block w-full text-center bg-[#990e06] hover:bg-[#7a0b05] text-white py-3 rounded-full font-semibold text-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-[#990e06]">
                                Đặt hàng
                            </button>
                            <p class="text-xs text-gray-500 mt-3 text-center">Điền thông tin để chúng tôi liên hệ và
                                giao hàng.</p>
                        </div>
                    </aside>
                @endif
            </div>
        @else
            <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center shadow-sm">
                <i class="ri-shopping-bag-3-line text-4xl text-gray-300" aria-hidden="true"></i>
                <p class="mt-3 text-gray-600">
                    @if ($isQuaTetCart)
                        Giỏ quà Tết đang trống.
                    @else
                        Giỏ sản phẩm hiện đang trống.
                    @endif
                </p>
                <a href="{{ $isQuaTetCart ? url('/qua-tet') . '#product' : route('ruou-vang') }}"
                    class="mt-4 inline-flex rounded-full bg-primary px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary/90">
                    {{ $isQuaTetCart ? 'Chọn hộp quà Tết' : 'Tiếp tục mua sản phẩm' }}
                </a>
            </div>
        @endif
    </main>

    <div id="order-modal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
        <div class="absolute inset-0 bg-black/50" id="order-modal-backdrop"></div>
        <div class="absolute inset-0 flex items-center justify-center p-4 overflow-y-auto">
            <div class="relative bg-white rounded-2xl shadow-xl w-full max-w-lg my-8" role="dialog"
                aria-labelledby="order-modal-title">
                <button type="button" id="order-modal-close"
                    class="absolute top-4 right-4 text-gray-400 hover:text-gray-600" aria-label="Đóng">
                    <i class="ri-close-line text-2xl"></i>
                </button>
                <form id="order-form" action="{{ route('booking') }}" method="post" class="p-6 sm:p-8 text-left">
                    @csrf
                    <input type="hidden" name="form_type" id="form_type" value="{{ $defaultFormType }}">
                    <input type="hidden" name="count_combo" id="count_combo_hidden" value="1">
                    <input type="hidden" name="order_summary" id="order_summary" value="">
                    <input type="hidden" name="note" id="order_note" value="">

                    <h2 id="order-modal-title" class="font-playfair text-2xl font-bold text-gray-900 mb-1 pr-8">THÔNG
                        TIN ĐẶT HÀNG</h2>
                    <p class="text-sm text-gray-500 mb-6">Thông tin sẽ được gửi tới bộ phận chăm sóc khách hàng.</p>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Họ và tên <span
                                    class="text-red-600">*</span></label>
                            <input type="text" name="name" required
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Số điện thoại <span
                                    class="text-red-600">*</span></label>
                            <input type="tel" name="phone" required
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Địa chỉ nhận hàng <span
                                    class="text-red-600">*</span></label>
                            <input type="text" name="address" required
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Ghi chú</label>
                            <textarea name="customer_note" id="customer_note" rows="3"
                                class="w-full px-4 py-2.5 rounded-lg border border-gray-200 focus:ring-2 focus:ring-primary/30 focus:border-primary resize-y"
                                placeholder="Yêu cầu thêm về đơn hàng (không bắt buộc)"></textarea>
                        </div>
                        <div class="rounded-lg bg-gray-50 p-4 text-sm text-gray-700 whitespace-pre-line leading-relaxed"
                            id="order-summary-text"></div>
                        <button type="submit" id="order-submit"
                            class="w-full bg-[#990e06] hover:bg-[#7a0b05] text-white py-3 rounded-full font-semibold text-lg">
                            Gửi đơn hàng
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const currencySuffix = @json(' ' . config('data.currency', 'VNĐ'));

            function formatPrice(amount) {
                return amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.') + currencySuffix;
            }

            const quaTetDiscountTiers = @json($quaTetDiscountTiers);
            const isQuaTetCart = @json($isQuaTetCart);

            function rowMaxQty(row) {
                return row?.classList?.contains('cart-row-qua-tet') ? 999 : 99;
            }

            function clampQty(n, maxQty = 99) {
                return Math.min(maxQty, Math.max(1, parseInt(n, 10) || 1));
            }

            function quaTetPercentForQty(qty) {
                const q = clampQty(qty, 999);
                for (const tier of quaTetDiscountTiers) {
                    if (q >= tier.min) {
                        return tier.percent;
                    }
                }
                return 0;
            }

            function quaTetSaleUnit(listPrice, qty) {
                const percent = quaTetPercentForQty(qty);
                return Math.round(listPrice * (100 - percent) / 100);
            }

            function formatUnitPrices(row, listUnit, saleUnit) {
                const unitStrike = row.querySelector('.unit-price-list');
                const unitSale = row.querySelector('.unit-price-sale');
                if (unitStrike && unitSale && listUnit > saleUnit) {
                    unitStrike.textContent = formatPrice(listUnit);
                    unitStrike.classList.remove('hidden');
                    unitSale.textContent = formatPrice(saleUnit);
                } else if (unitSale) {
                    unitSale.textContent = formatPrice(saleUnit);
                    const strike = row.querySelector('.unit-price-list');
                    if (strike) {
                        strike.classList.add('hidden');
                    }
                }
            }

            function getQuaTetTotalQty() {
                if (!isQuaTetCart) {
                    return 0;
                }
                let total = 0;
                document.querySelectorAll('.cart-row-qua-tet .qty-input').forEach((input) => {
                    const row = input.closest('.cart-row-qua-tet');
                    total += clampQty(input.value, rowMaxQty(row));
                });

                return total;
            }

            function syncQuaTetPricing() {
                if (!isQuaTetCart) {
                    return;
                }
                const orderQty = Math.max(1, getQuaTetTotalQty());
                const orderPercent = quaTetPercentForQty(orderQty);
                const sampleCount = document.querySelectorAll('.cart-row-qua-tet').length;

                document.querySelectorAll('.cart-row-qua-tet').forEach((row) => {
                    const listUnit = parseInt(row.dataset.quaTetListPrice, 10) || 0;
                    const input = row.querySelector('.qty-input');
                    const lineQty = input ? clampQty(input.value, rowMaxQty(row)) : 1;
                    if (input) {
                        input.value = lineQty;
                    }
                    const saleUnit = quaTetSaleUnit(listUnit, orderQty);
                    row.dataset.price = String(saleUnit);
                    row.dataset.listPrice = String(listUnit);
                    const badge = row.querySelector('.qua-tet-discount-badge');
                    if (badge) {
                        badge.textContent = '-' + orderPercent + '%';
                    }
                    formatUnitPrices(row, listUnit, saleUnit);
                    const mobileStrike = row.querySelector('.mobile-list-unit');
                    const mobileSale = row.querySelector('.current-line-mobile');
                    if (mobileStrike && mobileSale && listUnit > saleUnit) {
                        mobileStrike.textContent = formatPrice(listUnit);
                        mobileStrike.classList.remove('hidden');
                        mobileSale.textContent = formatPrice(saleUnit) + ' × ' + lineQty;
                    } else if (mobileSale) {
                        mobileSale.textContent = formatPrice(saleUnit) + ' × ' + lineQty;
                    }
                });
                document.querySelectorAll('.qua-tet-discount-badge').forEach((badge) => {
                    badge.textContent = '-' + orderPercent + '%';
                });
                const activeEl = document.getElementById('qua-tet-active-discount');
                if (activeEl) {
                    activeEl.textContent = 'Đang áp dụng: giảm ' + orderPercent + '% cho ' + orderQty +
                        ' hộp' + (sampleCount > 1 ? ' (' + sampleCount + ' mẫu)' : '');
                }
                const summaryEl = document.getElementById('qua-tet-discount-percent');
                if (summaryEl) {
                    summaryEl.textContent = 'Giảm ' + orderPercent + '%';
                }
            }

            function getCombo2Qty() {
                const primary = document.querySelector('.cart-row[data-primary-combo="combo_2"]');
                const input = primary?.querySelector('.qty-input');
                return input ? clampQty(input.value) : 1;
            }

            function syncIncludedGiftDisplay() {
                const giftQty = getCombo2Qty();
                document.querySelectorAll('.included-qty').forEach((el) => {
                    el.textContent = giftQty;
                });
                const includedRow = document.querySelector('.cart-row[data-included="1"]');
                if (!includedRow) {
                    return;
                }
                const listPrice = parseInt(includedRow.dataset.listPrice, 10) || 0;
                const struckTotal = formatPrice(listPrice * giftQty);
                includedRow.querySelectorAll('.included-list-total-strike').forEach((el) => {
                    el.textContent = struckTotal;
                });
            }

            function getCartState() {
                syncQuaTetPricing();
                const rows = document.querySelectorAll('.cart-row');
                let subtotal = 0;
                let totalQty = 0;
                const lines = [];

                rows.forEach((row) => {
                    const price = parseInt(row.dataset.price, 10);
                    const name = row.querySelector('h2')?.textContent?.trim() || row.dataset.comboKey;
                    if (row.dataset.included === '1') {
                        const giftQty = getCombo2Qty();
                        const listPrice = parseInt(row.dataset.listPrice, 10) || 0;
                        lines.push({
                            name: name + ' (tặng kèm)',
                            qty: giftQty,
                            lineTotal: 0,
                            listValue: listPrice * giftQty,
                            key: row.dataset.comboKey,
                        });
                        return;
                    }
                    const input = row.querySelector('.qty-input');
                    const qty = input ? clampQty(input.value, rowMaxQty(row)) : 1;
                    const lineTotal = price * qty;
                    const listUnit = parseInt(row.dataset.listPrice, 10);
                    const listValue = !Number.isNaN(listUnit) && listUnit > price ? listUnit * qty : undefined;
                    subtotal += lineTotal;
                    totalQty += qty;
                    lines.push({
                        name,
                        qty,
                        lineTotal,
                        listValue,
                        key: row.dataset.comboKey
                    });
                });

                return {
                    subtotal,
                    totalQty,
                    lines
                };
            }

            function syncLineTotals() {
                syncQuaTetPricing();
                document.querySelectorAll('.cart-row').forEach((row) => {
                    const input = row.querySelector('.qty-input');
                    if (!input || row.dataset.included === '1') {
                        return;
                    }
                    const price = parseInt(row.dataset.price, 10);
                    const qty = clampQty(input.value, rowMaxQty(row));
                    input.value = qty;
                    const lineTotal = price * qty;
                    const formatted = formatPrice(lineTotal);
                    const lineEl = row.querySelector('.line-total');
                    const mobileEl = row.querySelector('.current-line-mobile') || row.querySelector(
                        '.line-total-mobile');
                    const unitPrice = formatPrice(price);
                    if (lineEl) lineEl.textContent = formatted;
                    if (mobileEl && !row.classList.contains('cart-row-qua-tet')) {
                        mobileEl.textContent = unitPrice + ' × ' + qty;
                    }
                });

                syncIncludedGiftDisplay();

                const {
                    subtotal
                } = getCartState();
                const subtotalEl = document.getElementById('subtotal');
                const grandTotalEl = document.getElementById('grand-total');
                if (subtotalEl) {
                    subtotalEl.textContent = formatPrice(subtotal);
                }
                if (grandTotalEl) {
                    grandTotalEl.textContent = formatPrice(subtotal);
                }
            }

            function persistProductCart() {
                const productRows = Array.from(document.querySelectorAll('.cart-row'))
                    .filter((row) => row.dataset.comboKey?.startsWith('product_'));
                if (productRows.length === 0 && !@json($isProductCart)) {
                    return Promise.resolve();
                }

                const items = {};
                productRows.forEach((row) => {
                    const slug = row.dataset.comboKey.replace(/^product_/, '');
                    const quantity = clampQty(row.querySelector('.qty-input')?.value);
                    items[slug] = quantity;
                });

                return fetch('{{ route('product.cart.update') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        items
                    })
                }).catch(() => {});
            }

            function persistQuaTetCart() {
                if (!isQuaTetCart) {
                    return Promise.resolve();
                }
                const items = {};
                document.querySelectorAll('.cart-row-qua-tet').forEach((row) => {
                    const code = row.dataset.quaTetCode;
                    const input = row.querySelector('.qty-input');
                    if (!code || !input) {
                        return;
                    }
                    items[code] = clampQty(input.value, rowMaxQty(row));
                });

                return fetch('{{ route('qua-tet.cart.update') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        items
                    })
                }).catch(() => {});
            }

            function persistCarts() {
                return Promise.all([persistProductCart(), persistQuaTetCart()]);
            }

            function cartItemUnitLabel(key) {
                if (key?.startsWith('product_')) {
                    return 'sản phẩm';
                }
                if (key?.startsWith('qua_tet_')) {
                    return 'hộp';
                }
                return 'combo';
            }

            function buildOrderNote() {
                const {
                    lines,
                    subtotal
                } = getCartState();
                const orderQuaTetPercent = isQuaTetCart ? quaTetPercentForQty(Math.max(1, getQuaTetTotalQty())) : 0;
                const parts = lines.map((l) => {
                    const itemLabel = cartItemUnitLabel(l.key);
                    if (l.listValue && l.key?.startsWith('qua_tet_') && orderQuaTetPercent > 0) {
                        return l.name + ': ' + l.qty + ' hộp (giảm ' + orderQuaTetPercent + '%: ' +
                            formatPrice(l.listValue) + ' → ' + formatPrice(l.lineTotal) + ')';
                    }
                    if (l.listValue) {
                        return l.name + ': ' + l.qty + ' combo (trị giá ' + formatPrice(l.listValue) + ' → ' +
                            formatPrice(0) + ')';
                    }
                    return l.name + ': ' + l.qty + ' ' + itemLabel + ' (' + formatPrice(l.lineTotal) + ')';
                });
                if (parts.length > 0) {
                    return parts.join('\n') + '\n\nTổng: ' + formatPrice(subtotal);
                }
                const billable = document.querySelector('.cart-row:not([data-included="1"])');
                if (billable) {
                    const name = billable.querySelector('h2')?.textContent?.trim() || billable.dataset.comboKey;
                    const qty = billable.querySelector('.qty-input')?.value || '1';
                    const price = parseInt(billable.dataset.price, 10) || 0;
                    const lineTotal = price * (parseInt(qty, 10) || 1);
                    const unitLabel = cartItemUnitLabel(billable.dataset.comboKey);
                    return name + ': ' + qty + ' ' + unitLabel + ' (' + formatPrice(lineTotal) + ')\n\nTổng: ' +
                        formatPrice(lineTotal);
                }
                return '';
            }

            function buildFullBookingNote() {
                const summary = buildOrderNote();
                const customer = document.getElementById('customer_note')?.value?.trim() || '';
                if (summary && customer) {
                    return summary + '\n\nGhi chú khách hàng: ' + customer;
                }
                if (summary) {
                    return summary;
                }
                if (customer) {
                    return 'Ghi chú khách hàng: ' + customer;
                }
                return '';
            }

            function syncBookingNoteFields() {
                const summary = buildOrderNote();
                const full = buildFullBookingNote();
                const summaryEl = document.getElementById('order_summary');
                const noteEl = document.getElementById('order_note');
                if (summaryEl) {
                    summaryEl.value = summary;
                }
                if (noteEl) {
                    noteEl.value = full;
                }
            }

            function updateFormType() {
                const formTypeEl = document.getElementById('form_type');
                const primary = document.querySelector('.cart-row[data-primary-combo]');
                if (primary) {
                    formTypeEl.value = primary.dataset.primaryCombo;
                    return;
                }
                const rows = document.querySelectorAll('.cart-row');
                const billableRows = Array.from(rows).filter((row) => row.dataset.included !== '1');
                if (billableRows.length === 1) {
                    formTypeEl.value = billableRows[0].dataset.comboKey;
                    return;
                }
                if (billableRows.length > 0 && billableRows.every((row) => row.classList.contains(
                        'cart-row-qua-tet'))) {
                    formTypeEl.value = 'qua_tet_cart';
                    return;
                }
                if (billableRows.length > 0 && billableRows.every((row) => row.dataset.comboKey?.startsWith(
                        'product_'))) {
                    formTypeEl.value = 'product_cart';
                    return;
                }
                formTypeEl.value = 'combo_cart';
            }

            document.querySelectorAll('.cart-row').forEach((row) => {
                row.querySelector('.remove-product')?.addEventListener('click', async () => {
                    row.remove();
                    syncLineTotals();
                    updateFormType();
                    await persistProductCart();
                    if (!document.querySelector('.cart-row')) {
                        window.location.reload();
                    }
                });

                row.querySelector('.remove-qua-tet')?.addEventListener('click', async () => {
                    row.remove();
                    syncLineTotals();
                    updateFormType();
                    syncBookingNoteFields();
                    await persistQuaTetCart();
                    if (!document.querySelector('.cart-row-qua-tet')) {
                        window.location.href = '{{ route('gio-hang', ['cart_type' => 'qua_tet']) }}';
                    }
                });

                const input = row.querySelector('.qty-input');
                if (!input) {
                    return;
                }
                row.querySelector('.qty-minus').addEventListener('click', () => {
                    input.value = clampQty(parseInt(input.value, 10) - 1, rowMaxQty(row));
                    syncLineTotals();
                    persistCarts();
                    syncBookingNoteFields();
                });
                row.querySelector('.qty-plus').addEventListener('click', () => {
                    input.value = clampQty(parseInt(input.value, 10) + 1, rowMaxQty(row));
                    syncLineTotals();
                    persistCarts();
                    syncBookingNoteFields();
                });
                input.addEventListener('change', () => {
                    syncLineTotals();
                    persistCarts();
                    syncBookingNoteFields();
                });
                input.addEventListener('input', () => {
                    syncLineTotals();
                    persistCarts();
                });
            });

            document.getElementById('buy-more-products')?.addEventListener('click', async (event) => {
                event.preventDefault();
                const destination = event.currentTarget.href;
                await persistProductCart();
                window.location.href = destination;
            });

            if (document.querySelector('.cart-row')) {
                syncLineTotals();
            }

            const modal = document.getElementById('order-modal');
            const openBtn = document.getElementById('btn-open-order');
            const closeBtn = document.getElementById('order-modal-close');
            const backdrop = document.getElementById('order-modal-backdrop');

            function openModal() {
                syncLineTotals();
                updateFormType();
                const state = getCartState();
                document.getElementById('count_combo_hidden').value = state.totalQty;
                syncBookingNoteFields();
                document.getElementById('order-summary-text').textContent = buildOrderNote();
                modal.classList.remove('hidden');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            }

            function closeModal() {
                modal.classList.add('hidden');
                modal.setAttribute('aria-hidden', 'true');
                document.body.style.overflow = '';
            }

            if (openBtn) {
                openBtn.addEventListener('click', openModal);
            }
            document.querySelectorAll('.js-cart-buy-now').forEach((btn) => {
                btn.addEventListener('click', openModal);
            });
            closeBtn.addEventListener('click', closeModal);
            backdrop.addEventListener('click', closeModal);

            const form = document.getElementById('order-form');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                syncLineTotals();
                updateFormType();
                await persistQuaTetCart();
                document.getElementById('count_combo_hidden').value = getCartState().totalQty;
                syncBookingNoteFields();

                const submitBtn = document.getElementById('order-submit');
                const originalText = submitBtn.textContent;
                submitBtn.textContent = 'Đang xử lý...';
                submitBtn.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: new FormData(form),
                    });
                    const result = await response.json().catch(() => ({}));
                    if (response.ok && result.status === 'success') {
                        await Swal.fire('Thành công!', 'Cảm ơn bạn đã đặt hàng. Chúng tôi sẽ liên hệ sớm.',
                            'success');
                        form.reset();
                        closeModal();
                    } else {
                        Swal.fire('Lỗi!', result.message || 'Có lỗi xảy ra, vui lòng thử lại!', 'error');
                    }
                } catch {
                    Swal.fire('Lỗi!', 'Lỗi kết nối!', 'error');
                }

                submitBtn.textContent = originalText;
                submitBtn.disabled = false;
            });
        })();
    </script>
</body>

</html>
