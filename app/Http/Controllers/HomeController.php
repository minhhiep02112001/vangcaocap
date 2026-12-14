<?php

namespace App\Http\Controllers;

use App\Support\QuaTetCartDiscount;

use App\Mail\SendEmailBooking;
use App\Models\Redirect;
use App\Repositories\Eloquent\BookingRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class HomeController extends Controller
{
    protected $model_tag;
    protected $model_post;

    public function __construct(
        public BookingRepository $bookingRepository,
    ) {}

    public function dashboard(Request $request)
    {
        return view('front_end.home', []);
    }

    public function ruouVang(Request $request)
    {
        return view('front_end.ruou_vang');
    }

    public function product(string $slug)
    {
        $category = config('data.config_product.categories.ruou_vang');
        $product = collect($category['products'] ?? [])->firstWhere('slug', $slug);

        abort_unless($product, 404);

        return view('front_end.product_detail', [
            'category' => $category,
            'product' => $product,
        ]);
    }
    
    public function gioHang(Request $request)
    {
        if ($request->filled('qua_tet_code')) {
            $this->pushQuaTetToSession((string) $request->query('qua_tet_code'));

            return redirect()->route('gio-hang', ['cart_type' => 'qua_tet']);
        }

        return view('front_end.cart');
    }

    public function addQuaTetToCart(string $code)
    {
        $this->pushQuaTetToSession($code);

        return redirect()->route('gio-hang', ['cart_type' => 'qua_tet']);
    }

    public function updateQuaTetCart(Request $request)
    {
        $catalog = collect(config('data.qua_tet', []))->keyBy('code');
        $requestedItems = $request->input('items', []);
        $cart = [];

        foreach ($requestedItems as $code => $quantity) {
            if (! $catalog->has($code)) {
                continue;
            }
            $qty = (int) $quantity;
            if ($qty > 0) {
                $cart[$code] = min(999, max(1, $qty));
            }
        }

        session(['qua_tet_cart' => $cart]);

        return response()->json(['success' => true]);
    }

    protected function pushQuaTetToSession(string $code): void
    {
        $item = collect(config('data.qua_tet', []))->firstWhere('code', $code);
        abort_unless(is_array($item), 404);

        $cart = session('qua_tet_cart', []);
        $cart[$code] = min(999, max(1, (int) ($cart[$code] ?? 0) + 1));
        session(['qua_tet_cart' => $cart]);
    }

    public function addProductToCart(string $slug)
    {
        $products = config('data.config_product.categories.ruou_vang.products', []);
        $product = collect($products)->firstWhere('slug', $slug);

        abort_unless(is_array($product), 404);

        $cart = session('product_cart', []);
        $cart[$slug] = min(99, max(1, (int) ($cart[$slug] ?? 0) + 1));
        session(['product_cart' => $cart]);

        return redirect()->route('gio-hang', ['cart_type' => 'product']);
    }

    public function updateProductCart(Request $request)
    {
        $products = config('data.config_product.categories.ruou_vang.products', []);
        $requestedItems = $request->input('items', []);
        $cart = [];

        foreach ($requestedItems as $slug => $quantity) {
            $product = collect($products)->firstWhere('slug', $slug);
            if (is_array($product)) {
                $cart[$slug] = min(99, max(1, (int) $quantity));
            }
        }

        session(['product_cart' => $cart]);

        return response()->json(['success' => true]);
    }
    public function page(Request $request)
    {
        return view('front_end.page', []);
    }
    public function khuyenMai(Request $request)
    {
        return view('front_end.khuyen_mai', []);
    }
    public function quaTet(Request $request)
    {
        return view('front_end.qua_tet', []);
    }

    public function chinhSachThanhToan()
    {
        return view('front_end.chinh-sach-thanh-toan');
    }
    public function chinhSachVeGia()
    {
        return view('front_end.chinh-sach-ve-gia');
    }
    public function chinhSachBaoMat()
    {
        return view('front_end.chinh-sach-bao-mat');
    }

    public function chinhSachVanChuyenVaDoiTraHang()
    {
        return view('front_end.chinh-sach-van-chuyen-va-doi-tra-hang');
    }

    public function phuongThucTiepCanVaKhieuNai()
    {
        return view('front_end.phuong-thuc-tiep-can-va-khieu-nai');
    }

    public function dieuKienHanCheTrongViecCungCapHangHoa()
    {
        return view('front_end.dieu-kien-han-che-trong-viec-cung-cap-hang-hoa');
    }


    public function booking(Request $request)
    {
        try {
            $validated = $request->validate([
                'name' => 'required',
                'phone' => 'required',
                'address' => 'required',
                'form_type' => 'required',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        $input = $validated;
        if ($request->has('count_combo')) {
            $input['count_combo'] = $request->input('count_combo');
        }
        $input['note'] = $this->resolveBookingNote($request, $input);
        if ($input['note'] === null || $input['note'] === '') {
            $qty = max(1, (int) $request->input('count_combo', 1));
            $input['note'] = 'Đặt hàng ' . ($input['form_type'] ?? 'combo') . ": {$qty} combo";
        }

        try {
            $booking =  $this->bookingRepository->create($input);
            $redirect = null;
            if ($input['form_type'] === 'form_4') {
                $redirect = url('/uu-dai-dac-biet');
            }

            $this->sendBookingMailSync($booking);

            if (str_starts_with((string) $input['form_type'], 'product_')) {
                session()->forget('product_cart');
            }

            if ($input['form_type'] === 'qua_tet_cart' || str_starts_with((string) $input['form_type'], 'qua_tet_')) {
                session()->forget('qua_tet_cart');
            }

            return response()->json([
                'status' => 'success',
                'redirect' => $redirect,
            ], 200);
        } catch (\Throwable $ex) {
            Log::error('Booking mail failed', [
                'message' => $ex->getMessage(),
                'form_type' => $request->input('form_type'),
                'mail_host' => config('mail.mailers.smtp.host'),
                'mail_port' => config('mail.mailers.smtp.port'),
                'mail_username_set' => ! empty(config('mail.mailers.smtp.username')),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => config('app.debug') ? $ex->getMessage() : 'Có lỗi khi gửi đơn.',
            ], 500);
        }
    }

    protected function formatOrderDetailNote(string $note): string
    {
        $note = trim($note);
        if ($note === '') {
            return $note;
        }

        if (! str_contains($note, "\n") && str_contains($note, ';')) {
            $note = preg_replace('/\s*;\s*/', "\n", $note) ?? $note;
        }

        return preg_replace('/\s*[—\-]\s*Tổng:\s*/u', "\n\nTổng: ", $note) ?? $note;
    }

    protected function composeBookingNote(string $summary, string $customerNote): string
    {
        $summary = $this->formatOrderDetailNote($summary);

        if ($summary !== '' && $customerNote !== '') {
            return $summary . "\n\nGhi chú khách hàng: " . $customerNote;
        }
        if ($summary !== '') {
            return $summary;
        }
        if ($customerNote !== '') {
            return 'Ghi chú khách hàng: ' . $customerNote;
        }

        return '';
    }

    protected function defaultComboOrderLine(string $comboKey, int $qty): string
    {
        $combo = config("data.combo.{$comboKey}");
        if (! is_array($combo)) {
            return "{$comboKey}: {$qty} combo";
        }

        $price = number_format((int) ($combo['price'] ?? 0), 0, ',', '.');

        return ($combo['name'] ?? $comboKey) . ": {$qty} combo ({$price} VNĐ)";
    }

    protected function quaTetItemFromConfig(string $code): ?array
    {
        $item = collect(config('data.qua_tet', []))->firstWhere('code', $code);

        return is_array($item) ? $item : null;
    }

    protected function defaultQuaTetOrderLine(string $code, int $qty): string
    {
        $item = $this->quaTetItemFromConfig($code);
        if ($item === null) {
            return "{$code}: {$qty} hộp";
        }

        $listPrice = (int) ($item['price'] ?? 0);
        $qty = max(1, $qty);
        $unitPrice = QuaTetCartDiscount::saleUnitPrice($listPrice, $qty);
        $lineTotal = number_format($unitPrice * $qty, 0, ',', '.');
        $name = $item['name'] ?? $code;
        $percent = QuaTetCartDiscount::percentForQuantity($qty);

        if ($percent > 0 && $unitPrice < $listPrice) {
            $listTotal = number_format($listPrice * $qty, 0, ',', '.');

            return "{$name}: {$qty} hộp (giảm {$percent}%: {$listTotal} VNĐ → {$lineTotal} VNĐ)";
        }

        return "{$name}: {$qty} hộp ({$lineTotal} VNĐ)";
    }

    protected function resolveBookingNote(Request $request, array $input): string
    {
        $summary = trim((string) $request->input('order_summary', ''));
        $customerNote = trim((string) $request->input('customer_note', ''));
        $legacyNote = trim((string) $request->input('note', ''));

        // Ưu tiên tóm tắt giỏ (order_summary) — không phụ thuộc field note ẩn trên VPS/cache JS cũ
        if ($summary !== '' || $customerNote !== '') {
            $composed = $this->composeBookingNote($summary, $customerNote);
            if ($composed !== '') {
                return $this->formatOrderDetailNote($composed);
            }
        }

        if ($legacyNote !== '' && ! preg_match('/^Ghi chú khách hàng:\s*$/u', $legacyNote)) {
            return $this->formatOrderDetailNote($legacyNote);
        }

        $formType = (string) ($input['form_type'] ?? '');
        $qty = max(1, (int) $request->input('count_combo', 1));

        $comboKey = match ($formType) {
            'form_1', 'combo_1' => 'combo_1',
            'form_2', 'combo_2', 'form_4' => 'combo_2',
            default => in_array($formType, ['combo_1', 'combo_2'], true) ? $formType : null,
        };

        if ($comboKey !== null) {
            return $this->defaultComboOrderLine($comboKey, $qty);
        }

        if ($formType === 'qua_tet_cart') {
            $orderQty = max(1, (int) $request->input('count_combo', $qty));
            $sessionCart = session('qua_tet_cart', []);
            if (is_array($sessionCart) && $sessionCart !== []) {
                $orderQty = max($orderQty, (int) array_sum($sessionCart));
            }

            return "Đơn hàng quà Tết ({$orderQty} hộp, giảm " . QuaTetCartDiscount::percentForQuantity($orderQty) . '%)';
        }

        if (str_starts_with($formType, 'qua_tet_')) {
            return $this->defaultQuaTetOrderLine($formType, $qty);
        }

        if ($formType === 'combo_cart') {
            return "Đơn hàng giỏ hàng: {$qty} combo";
        }

        $formLabels = [
            'form_3' => 'Ưu đãi đặc biệt - 6 CHAI RƯỢU VANG ELLETRA PRIMITIVO',
        ];
        if (isset($formLabels[$formType])) {
            return $formLabels[$formType] . ": {$qty} combo";
        }

        return $formType !== ''
            ? "Đăng ký ({$formType}): {$qty} combo"
            : "Đăng ký combo: {$qty} combo";
    }

    protected function bookingReceiverEmail(): string
    {
        $email = trim((string) config('data.email_receiver', ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('EMAIL_RECEIVER trong .env không hợp lệ hoặc chưa cấu hình.');
        }

        return strtolower($email);
    }

    /**
     * Gửi mail đồng bộ (không queue). Thử mailer mặc định rồi smtp_ssl cho VPS.
     */
    protected function sendBookingMailSync($booking): void
    {
        $username = config('mail.mailers.smtp.username');
        $password = config('mail.mailers.smtp.password');
        if (empty($username) || empty($password)) {
            throw new \RuntimeException(
                'Thiếu MAIL_USERNAME / MAIL_PASSWORD trên server (.env không được deploy qua FTP — cần cấu hình tay trên VPS).'
            );
        }

        $to = $this->bookingReceiverEmail();

        $mailers = array_values(array_unique([config('mail.default', 'smtp'), 'smtp_ssl', ]));

        $lastError = null; 
        $mailable = new SendEmailBooking($booking);

        foreach ($mailers as $mailer) {
            if (! config("mail.mailers.{$mailer}")) {
                continue;
            }
            try {
                Mail::mailer($mailer)->to($to)->send($mailable);

                Log::info('Booking mail sent', [
                    'mailer' => $mailer,
                    'to' => $to,
                    'booking_id' => $booking->id,
                    'form_type' => $booking->form_type,
                    'from' => config('mail.from.address'),
                ]);

                return;
            } catch (\Throwable $e) {
                $lastError = $e;
                Log::warning('Booking mail attempt failed', [
                    'mailer' => $mailer,
                    'to' => $to,
                    'booking_id' => $booking->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        throw $lastError ?? new \RuntimeException('Không gửi được email booking.');
    }

    public function redirect(Request $request)
    {
        return abort(404);
    }

    public function redirect301(Request $request, $slug)
    {
        $url = $request->url();
        $url = str_replace('http://', 'https://', $url);
        $link = Redirect::where('url_old', $url)->where('is_status', 1)->first();
        if (!empty($link)) {
            return redirect($link->url_new, 301);
        }
        return abort(404);;
    }
}
