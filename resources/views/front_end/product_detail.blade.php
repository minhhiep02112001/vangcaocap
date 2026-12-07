@php
    $currency = config('data.currency', 'VNĐ');
    $formatPrice = fn(int $amount): string => number_format($amount, 0, ',', '.') . ' ' . $currency;
    $details = preg_split('/\r\n|\r|\n/', (string) ($product['details'] ?? ''));
    $product['price'] = (int) round((int) $product['original_price'] * 0.75);
    $originalPrice = (int) $product['original_price'];
    $originParts = array_map('trim', explode(' - ', (string) ($product['origin'] ?? ''), 2));
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $product['name'] }} - The Best Wine</title>
    <meta name="description" content="{{ $product['name'] }} - {{ $product['type'] }} {{ $product['origin'] }}">
    <link rel="icon" type="image/png" href="/assets/uploads/favicon.png">
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#8C1C2C',
                        secondary: '#D4AF37',
                        brandGreen: '#0E5E22'
                    },
                    fontFamily: {
                        playfair: ['Playfair Display', 'serif']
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
            box-shadow: 0 4px 30px rgba(0, 0, 0, .08);
        }
    </style>
</head>

<body class="min-h-screen bg-[#faf9f7] text-gray-800">
    @include('front_end.layout.home_main_header', ['activeNav' => 'ruou-vang'])

    <main class="pt-[80px]">
        <div class="border-b border-gray-100 bg-white">
            <div class="mx-auto max-w-7xl px-4 py-3 text-xs text-gray-500 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="hover:text-primary">Trang chủ</a>
                <span class="mx-2 text-gray-300">/</span>
                <a href="{{ route('ruou-vang') }}" class="hover:text-primary">Rượu vang</a>
                <span class="mx-2 text-gray-300">/</span>
                <span class="text-gray-700">{{ $product['name'] }}</span>
            </div>
        </div>

        <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-16">
            <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)] lg:gap-14">
                <div
                    class="relative mx-auto flex aspect-[2/3] w-full max-w-[520px] items-center justify-center overflow-hidden rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-8">
                    <div class="absolute left-5 top-5 h-16 w-16 rounded-full border border-secondary/40"></div>
                    <img src="{{ asset($product['image']) }}" alt="{{ $product['name'] }}"
                        class="relative z-10 h-full w-full object-cover object-center drop-shadow-[0_24px_18px_rgba(0,0,0,0.16)]">
                    <span
                        class="absolute bottom-5 left-1/2 h-3 w-2/3 -translate-x-1/2 rounded-[50%] bg-black/10 blur-md"></span>
                </div>

                <div class="flex flex-col justify-center">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-[0.22em] text-primary/70">Vang nhập khẩu
                        chính hãng</p>
                    <h1 class="font-playfair text-3xl font-bold leading-tight text-primary sm:text-4xl">
                        {{ $product['name'] }}
                    </h1>

                    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div class="flex gap-3">
                            <i class="ri-plant-line text-xl text-primary"></i>
                            <div>
                                <p class="text-xs text-gray-400">Giống nho</p>
                                <p class="text-sm font-semibold">{{ $product['grape'] }}</p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <i class="ri-goblet-line text-xl text-primary"></i>
                            <div>
                                <p class="text-xs text-gray-400">Loại rượu</p>
                                <p class="text-sm font-semibold">{{ $product['type'] }}</p>
                            </div>
                        </div>
                        @if (!empty($product['brand']))
                            <div class="flex gap-3">
                                <i class="ri-award-line text-xl text-primary"></i>
                                <div>
                                    <p class="text-xs text-gray-400">Hãng sản xuất</p>
                                    <p class="text-sm font-semibold">{{ $product['brand'] }}</p>
                                </div>
                            </div>
                        @endif
                        <div class="flex gap-3">
                            <i class="ri-global-line text-xl text-primary"></i>
                            <div>
                                <p class="text-xs text-gray-400">Vùng</p>
                                <p class="text-sm font-semibold">{{ $originParts[0] ?? '' }}</p>
                            </div>
                        </div>
                        @if (!empty($originParts[1]))
                            <div class="flex gap-3">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-primary" viewBox="0 0 24 24"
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
                                <div>
                                    <p class="text-xs text-gray-400">Xuất xứ</p>
                                    <p class="text-sm font-semibold">{{ $originParts[1] }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="flex gap-3">
                            <i class="ri-percent-line text-xl text-primary"></i>
                            <div>
                                <p class="text-xs text-gray-400">Nồng độ cồn</p>
                                <p class="text-sm font-semibold">{{ $product['abv'] }}</p>
                            </div>
                        </div>
                    </div>


                    <div class="mt-6 border-y border-dashed border-secondary/60 py-5">
                        <p class="text-sm text-gray-500">Giá bán</p>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span
                                class="text-sm text-gray-400 line-through sm:text-base">{{ $formatPrice($originalPrice) }}</span>
                            <span class="rounded bg-red-100 px-2 py-1 text-xs font-bold text-red-700">-25%</span>
                        </div>
                        <p class="text-3xl font-bold text-primary sm:text-4xl">
                            {{ $formatPrice((int) $product['price']) }}</p>
                    </div>

                    <div class="mt-7 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-100">
                        <h2 class="font-semibold text-gray-900">Thông tin sản phẩm</h2>
                        <ul class="mt-3 space-y-2 text-sm leading-relaxed text-gray-600">
                            @foreach ($details as $detail)
                                @if (trim($detail) !== '')
                                    <li class="flex gap-2"><span
                                            class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-secondary"></span><span>{{ $detail }}</span>
                                    </li>
                                @endif
                            @endforeach
                        </ul>
                    </div>

                    <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                        <a href="{{ route('product.cart.add', ['slug' => $product['slug']]) }}"
                            class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-5 py-3 font-semibold text-white transition hover:bg-primary/90">
                            <i class="ri-phone-line"></i> Mua ngay
                        </a>
                    </div>

                    <div
                        class="mt-6 grid grid-cols-2 gap-2 border-y border-dashed border-secondary/60 py-5 sm:grid-cols-4 sm:gap-3">
                        <h4 class="col-span-2 mb-1 text-sm font-bold uppercase tracking-wide text-primary sm:col-span-4 sm:text-base">
                            Liên hệ nếu mua số lượng lớn
                        </h4>

                        <a href="tel:092.689.6868"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#c8102e] px-3 py-3 text-xs font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#a90d26] hover:shadow-md">
                            <i class="ri-phone-line text-base"></i><span>Hotline HN</span>
                        </a>
                        <a href="tel:0988393000"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#08aef0] px-3 py-3 text-xs font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#078fca] hover:shadow-md">
                            <i class="ri-phone-line text-base"></i><span>Hotline SG</span>
                        </a>
                        <a href="https://zalo.me/0904641325" target="_blank" rel="noopener"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#0866ff] px-3 py-3 text-xs font-bold text-white transition hover:-translate-y-0.5 hover:bg-[#0052d6] hover:shadow-md">
                            <i class="ri-chat-1-line text-base"></i><span>Zalo</span>
                        </a>
                        <a href="https://www.facebook.com/messages/t/100824539542485" target="_blank" rel="noopener"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-[#ffdc00] px-3 py-3 text-xs font-bold text-gray-900 transition hover:-translate-y-0.5 hover:bg-[#f2cd00] hover:shadow-md">
                            <i class="ri-messenger-line text-base"></i><span>Messenger</span>
                        </a>
                    </div>

                </div>
            </div>

            <div
                class="mt-10 grid gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-gray-100 sm:grid-cols-3 sm:p-6">
                <div class="flex gap-3"><i class="ri-shield-check-line text-2xl text-primary"></i>
                    <div>
                        <p class="font-semibold">Sản phẩm chính hãng</p>
                        <p class="mt-1 text-xs text-gray-500">Cam kết nguồn gốc rõ ràng.</p>
                    </div>
                </div>
                <div class="flex gap-3"><i class="ri-truck-line text-2xl text-primary"></i>
                    <div>
                        <p class="font-semibold">Giao hàng toàn quốc</p>
                        <p class="mt-1 text-xs text-gray-500">Đóng gói cẩn thận, an toàn.</p>
                    </div>
                </div>
                <div class="flex gap-3"><i class="ri-customer-service-2-line text-2xl text-primary"></i>
                    <div>
                        <p class="font-semibold">Tư vấn tận tâm</p>
                        <p class="mt-1 text-xs text-gray-500">Hỗ trợ chọn vang phù hợp.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    @include('front_end.layout.footer')
    @include('front_end.block.share_social')
    @include('front_end.block.age_verification_popup')

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const button = document.querySelector('button[class*="md:hidden"]');
            const nav = document.querySelector('.nav-mobile');
            const header = document.getElementById('main-header');
            if (button && nav) button.addEventListener('click', () => {
                nav.classList.toggle('hidden');
                nav.classList.toggle('flex');
            });
            window.addEventListener('scroll', () => header?.classList.toggle('scrolled', window.scrollY > 50));
        });
    </script>
</body>

</html>
