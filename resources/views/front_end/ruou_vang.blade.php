@php
    $category = config('data.config_product.categories.ruou_vang');
    $products = $category['products'] ?? [];
    $perPage = 15;
    $total = count($products);
    $banner = $category['banner'] ?? [];
    $priceFilters = $category['price_filters'] ?? [];
    $currency = config('data.currency', 'VNĐ');
    $formatPrice = function (int $amount) use ($currency): string {
        return number_format($amount, 0, ',', '.') . ' ' . $currency;
    };
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $category['title'] ?? 'Rượu Vang' }} - The Best Wine</title>
    <meta name="description" content="{{ $category['intro'] ?? '' }}">
    <link rel="icon" type="image/png" href="/assets/uploads/favicon.png">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#8C1C2C',
                        secondary: '#D4AF37',
                        brandGreen: '#0E5E22',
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
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.6.0/remixicon.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        .font-playfair {
            font-family: 'Playfair Display', serif;
        }

        #main-header.scrolled {
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.08);
        }

        .product-card:hover {
            box-shadow: 0 12px 40px rgba(140, 28, 44, 0.12);
        }

        .price-filter-active {
            color: #8C1C2C;
            font-weight: 600;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .font-playfair {
            font-family: Playfair Display, serif;
        }

        .home-btn-register {
            display: flex;
            align-items: center;
            justify-content: center;
            width: min(100%, 32rem);
            min-height: 3.5rem;
            margin-inline: auto;
            padding: 0.85rem 1.5rem;
            gap: 0.5rem;
            border: 1px solid rgba(255, 255, 255, 0.22);
            border-radius: 9999px;
            background: linear-gradient(135deg, #8c1c2c, #b3263c);
            color: #fff;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: 0.02em;
            text-align: center;
            text-decoration: none;
            box-shadow: 0 8px 20px rgba(140, 28, 44, 0.28);
            transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .home-btn-register:hover {
            background: linear-gradient(135deg, #741522, #981d31);
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 12px 26px rgba(140, 28, 44, 0.38);
        }

        .home-btn-register:active {
            transform: translateY(0);
        }

        .home-btn-register__icon {
            width: 1.5rem;
            height: 1.5rem;
            flex: 0 0 auto;
            object-fit: contain;
            pointer-events: none;
        }

        .home-btn-register__text {
            line-height: inherit;
        }

        @media (max-width: 640px) {
            .home-btn-register {
                min-height: 3rem;
                padding: 0.75rem 1rem;
                gap: 0.35rem;
            }

            .home-btn-register__icon {
                width: 1.2rem;
                height: 1.2rem;
            }
        }

        .home-btn-register {
            background: #1877b6!important;
        }
    </style>
</head>

<body class="bg-gray-50 min-h-screen">
    @include('front_end.layout.home_main_header', ['activeNav' => 'ruou-vang'])

    <main class="pt-[80px]">
        {{-- Banner --}}
        <section class="relative isolate overflow-hidden bg-[#f4e8d6]">
            <img src="{{ asset($banner['image'] ?? '/assets/uploads/banner-ruou-vang.png') }}" alt=""
                class="relative z-0 block h-auto w-full">
            <div
                class="absolute inset-0 bg-gradient-to-t from-[#4f0710]/65 via-transparent to-transparent md:bg-gradient-to-r md:from-[#5f0712]/35 md:via-transparent md:to-transparent">
            </div>

        </section>


        <div class="max-w-7xl mx-auto  my-5">
            <a href="./gio-hang?combo_code=combo_3"
                class="home-btn-register home-btn-register--rounded home-btn-register--with-icon home-btn-register--desk-oneline text-sm sm:text-xl md:text-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <img src="{{ asset('assets/button_point.png') }}" alt="" class="home-btn-register__icon"
                    width="20" height="20" decoding="async">
                <span class="home-btn-register__text">
                    <span>Mua Ngay</span>
                </span>
            </a>
        </div>

        <div class="max-w-7xl mx-auto pb-4 sm:pb-6 lg:pb-8 pb-6 sm:pb-10">
            <header class="mb-6 sm:mb-8">
                <h1 class="font-playfair text-2xl sm:text-3xl md:text-4xl font-bold text-gray-900 mb-2">
                    {{ $category['title'] ?? 'Rượu Vang' }}
                </h1>
                <p class="text-sm sm:text-base text-gray-600 leading-relaxed max-w-3xl">
                    {{ $category['intro'] ?? '' }}
                </p>
            </header>

            <div
                class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4 pb-4 border-b border-gray-200">
                <p class="text-sm text-gray-600" id="result-summary">
                    Hiển thị kết quả 1–{{ min($perPage, $total) }} trong số <span
                        id="result-total">{{ $total }}</span>
                </p>
                <div class="flex items-center gap-2 sm:gap-3">
                    <span class="text-sm text-gray-500 hidden sm:inline">Sắp xếp:</span>
                    <select id="product-sort"
                        class="text-sm border border-gray-200 rounded-lg px-3 py-2 bg-white text-gray-800 focus:ring-2 focus:ring-primary/30 focus:border-primary">
                        <option value="default">Thứ tự mặc định</option>
                        <option value="price_asc">Giá: thấp đến cao</option>
                        <option value="price_desc">Giá: cao đến thấp</option>
                        <option value="name_asc">Tên: A → Z</option>
                    </select>
                </div>
            </div>

            <p class="text-sm font-semibold text-brandGreen mb-3">Khoảng giá:</p>
            <div class="flex flex-wrap gap-x-4 gap-y-2 mb-6 sm:mb-8 text-sm text-gray-600" id="price-filters">
                @foreach ($priceFilters as $filter)
                    <button type="button" data-filter-key="{{ $filter['key'] }}" data-min="{{ $filter['min'] ?? 0 }}"
                        data-max="{{ $filter['max'] ?? '' }}"
                        class="price-filter hover:text-primary transition-colors {{ $filter['key'] === 'all' ? 'price-filter-active' : '' }}">
                        {{ $filter['label'] }}
                    </button>
                @endforeach
            </div>

            <ul class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-1" id="product-grid">
                @foreach ($products as $index => $product)
                    @if ($index >= $perPage)
                        @break
                    @endif
                    @php
                        $originParts = array_map('trim', explode(' - ', (string) ($product['origin'] ?? ''), 2));
                        $tyle = round(
                            (($product['original_price'] - $product['price']) / $product['original_price']) * 100,
                        );
                    @endphp
                    <li class="product-card bg-white rounded-xl border border-gray-100 overflow-hidden transition-shadow duration-300"
                        data-price="{{ (int) $product['price'] }}" data-name="{{ $product['name'] }}"
                        data-order="{{ $index }}">
                        <div class="flex flex-row h-full min-h-[168px] sm:min-h-[192px] md:min-h-[210px]">
                            <a href="#"
                                class="relative flex h-full w-[46%] min-w-[120px] flex-shrink-0 items-center justify-center overflow-hidden bg-white p-2 sm:w-[48%] sm:min-w-[140px] sm:p-3 md:w-[50%]">
                                <img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }}"
                                    class="product-card-image absolute inset-0 block h-full w-full p-2 object-contain object-center sm:p-3">
                                @foreach ($product['badges'] ?? [] as $badge)
                                    <span
                                        class="absolute top-1.5 left-1.5 text-[10px] font-bold uppercase px-1.5 py-0.5 rounded {{ strtoupper($badge) === 'HOT' ? 'bg-red-600 text-white' : 'bg-amber-500 text-white' }}">
                                        {{ $badge }}
                                    </span>
                                @endforeach
                            </a>
                            <div class="flex-1 p-3 sm:p-4 flex flex-col border-l border-gray-100">
                                <a href="#"
                                    class="font-playfair  text-primary  font-semibold text-gray-900 text-sm sm:text-base leading-snug line-clamp-2 hover:text-primary mb-2">
                                    {{ $product['name'] }}
                                </a>
                                <ul class="space-y-1 text-xs sm:text-[13px] text-gray-600 flex-1">


                                    @if (!empty($product['origin']))
                                        <li class="flex items-start gap-2">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-brandGreen" viewBox="0 0 24 24"
                                                fill="currentColor" aria-hidden="true">
                                                <circle cx="12" cy="7" r="2.2" />
                                                <circle cx="8" cy="11" r="2.2" />
                                                <circle cx="16" cy="11" r="2.2" />
                                                <circle cx="6.5" cy="15" r="2.2" />
                                                <circle cx="12" cy="15" r="2.2" />
                                                <circle cx="17.5" cy="15" r="2.2" />
                                                <circle cx="9" cy="19" r="2.2" />
                                                <circle cx="15" cy="19" r="2.2" />
                                                <path d="M12 5.2c.6-2.2 2.1-3.5 4.7-3.7-.3 2.3-1.8 3.7-4.7 3.7Z" />
                                            </svg>
                                            <span>{{ $product['origin'] }}</span>
                                        </li>
                                    @endif
                                    @if (!empty($product['brand']))
                                        <li class="flex items-start gap-2">
                                            <i class="ri-award-line text-brandGreen shrink-0 mt-0.5"
                                                aria-hidden="true"></i>
                                            <span>{{ $product['brand'] }}</span>
                                        </li>
                                    @endif
                                    @if (!empty($product['country']))
                                        <li class="flex items-start gap-2">
                                            <i class="ri-global-line text-brandGreen shrink-0 mt-0.5"
                                                aria-hidden="true"></i>
                                            <span>{{ $product['country'] ?? '' }}</span>
                                        </li>
                                    @endif
                                    <li class="flex items-start gap-2">
                                        <i class="ri-goblet-line text-brandGreen shrink-0 mt-0.5"
                                            aria-hidden="true"></i>
                                        <span>{{ $product['type'] }}</span>
                                    </li>


                                    <li class="flex items-start gap-2">
                                        <i class="ri-plant-line text-brandGreen shrink-0 mt-0.5"
                                            aria-hidden="true"></i>
                                        <span class="line-clamp-1">{{ $product['grape'] }}</span>
                                    </li>
                                    <li class="flex items-start gap-2">
                                        <i class="ri-percent-line text-brandGreen shrink-0 mt-0.5"
                                            aria-hidden="true"></i>
                                        <span>{{ $product['abv'] }}</span>
                                    </li>
                                </ul>


                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] text-gray-400 line-through sm:text-xs">
                                        {{ $formatPrice($product['original_price']) }}
                                    </span>
                                    {{-- <span
                                        class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-700">-{{ $tyle }}%</span> --}}
                                </div>
                                <p class="text-base font-bold text-primary sm:text-lg">
                                    {{ $formatPrice((int) $product['price']) }}
                                </p>
                                <a href="{{ route('product.cart.add', ['slug' => $product['slug']]) }}"
                                    class="mt-1 inline-flex w-fit items-center gap-1.5 rounded-full border border-primary/20 bg-primary/5 px-5 py-2 text-xs font-semibold text-primary transition-all duration-200 hover:-translate-y-0.5 hover:border-primary hover:bg-primary hover:text-white hover:shadow-md hover:shadow-primary/20 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    Mua ngay
                                </a>
                                <div
                                    class=" grid grid-cols-3 lg:grid-cols-3 gap-1 border-t border-dashed border-secondary/60 sm:gap-2 mt-2 ">
                                    <h4 class="col-span-3 text-[11px] text-primary">
                                        Liên hệ nếu mua số lượng lớn
                                    </h4>

                                    <a href="tel:092.689.6868" aria-label="Gọi Hotline Hà Nội"
                                        class="inline-flex min-h-8 w-full items-center justify-center gap-0.5 rounded-lg bg-[#c8102e] px-1 py-0.5 text-[10px] font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#a90d26] hover:shadow-md lg:px-3 lg:text-sm">
                                        <i class="ri-phone-line text-xs"></i>
                                        <span>HN</span>
                                    </a>
                                    <a href="tel:0988393000" aria-label="Gọi Hotline Sài Gòn"
                                        class="inline-flex min-h-8 w-full items-center justify-center gap-0.5 rounded-lg bg-[#08aef0] px-1 py-0.5 text-[10px] font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#078fca] hover:shadow-md lg:px-3 lg:text-sm">
                                        <i class="ri-phone-line text-xs"></i>
                                        <span>SG</span>
                                    </a>
                                    <a href="https://zalo.me/0904641325" target="_blank" rel="noopener"
                                        aria-label="Liên hệ qua Zalo"
                                        class="inline-flex min-h-8 w-full items-center justify-center gap-0.5 rounded-lg bg-[#0866ff] px-1 py-0.5 text-[10px] font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#0052d6] hover:shadow-md lg:px-3 lg:text-[11px]">
                                        <i class="ri-chat-1-line text-xs"></i>
                                        <span>Zalo</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <p id="product-empty" class="hidden text-center text-gray-500 py-12">
                Không có sản phẩm trong khoảng giá đã chọn.
            </p>
        </div>
    </main>

    @include('front_end.layout.footer')
    @include('front_end.block.share_social')
    @include('front_end.block.age_verification_popup')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const menuButton = document.querySelector('button[class*="md:hidden"]');
            const nav = document.querySelector('.nav-mobile');
            const header = document.getElementById('main-header');
            if (menuButton && nav) {
                menuButton.addEventListener('click', function() {
                    nav.classList.toggle('hidden');
                    nav.classList.toggle('flex');
                    const icon = menuButton.querySelector('i');
                    icon.classList.toggle('ri-menu-line');
                    icon.classList.toggle('ri-close-line');
                });
            }
            window.addEventListener('scroll', function() {
                if (!header) return;
                header.classList.toggle('scrolled', window.scrollY > 50);
            });

            const grid = document.getElementById('product-grid');
            const items = Array.from(grid.querySelectorAll('.product-card'));
            const emptyEl = document.getElementById('product-empty');
            const resultSummary = document.getElementById('result-summary');
            const sortSelect = document.getElementById('product-sort');
            let activeFilter = document.querySelector('.price-filter-active');

            function matchesPrice(card, min, max) {
                const price = parseInt(card.dataset.price, 10);
                if (min && price < min) return false;
                if (max !== '' && max != null && price > parseInt(max, 10)) return false;
                return true;
            }

            function updateSummary(visible) {
                const count = visible.length;
                if (count === 0) {
                    resultSummary.textContent = 'Hiển thị 0 kết quả';
                    emptyEl.classList.remove('hidden');
                    grid.classList.add('hidden');
                } else {
                    resultSummary.textContent = 'Hiển thị kết quả 1–' + count + ' trong số ' + count;
                    emptyEl.classList.add('hidden');
                    grid.classList.remove('hidden');
                }
            }

            function applyFiltersAndSort() {
                const min = activeFilter ? parseInt(activeFilter.dataset.min || '0', 10) : 0;
                const max = activeFilter?.dataset.max ?? '';
                const sort = sortSelect.value;
                let visible = items.filter(function(card) {
                    return matchesPrice(card, min, max);
                });
                if (sort === 'price_asc') {
                    visible.sort((a, b) => parseInt(a.dataset.price) - parseInt(b.dataset.price));
                } else if (sort === 'price_desc') {
                    visible.sort((a, b) => parseInt(b.dataset.price) - parseInt(a.dataset.price));
                } else if (sort === 'name_asc') {
                    visible.sort((a, b) => a.dataset.name.localeCompare(b.dataset.name, 'vi'));
                } else {
                    visible.sort((a, b) => parseInt(a.dataset.order) - parseInt(b.dataset.order));
                }
                items.forEach((el) => el.classList.add('hidden'));
                visible.forEach((el) => {
                    el.classList.remove('hidden');
                    grid.appendChild(el);
                });
                updateSummary(visible);
            }

            document.querySelectorAll('.price-filter').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.querySelectorAll('.price-filter').forEach((b) => b.classList.remove(
                        'price-filter-active'));
                    btn.classList.add('price-filter-active');
                    activeFilter = btn;
                    applyFiltersAndSort();
                });
            });
            sortSelect.addEventListener('change', applyFiltersAndSort);
        });
    </script>
</body>

</html>
