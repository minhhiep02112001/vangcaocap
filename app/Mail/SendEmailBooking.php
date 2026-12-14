<?php

namespace App\Mail;

use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Gửi đồng bộ qua Mail::send() — không implement ShouldQueue. */
class SendEmailBooking extends Mailable
{

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(protected Booking $booking)
    {
        //
    }

    /**
     * Get the message envelope.
     *
     * @return \Illuminate\Mail\Mailables\Envelope
     */
    protected function formTypeLabel(): string
    {
        $formType = (string) ($this->booking->form_type ?? '');
        if ($formType === 'product_cart') {
            return 'Giỏ hàng sản phẩm';
        }
        if (str_starts_with($formType, 'product_')) {
            $slug = substr($formType, 8);
            $products = config('data.config_product.categories.ruou_vang.products', []);
            foreach ($products as $product) {
                if (($product['slug'] ?? '') === $slug) {
                    return 'Sản phẩm: ' . ($product['name'] ?? $slug);
                }
            }
        }

        if ($formType === 'qua_tet_cart') {
            return 'Giỏ hàng quà Tết';
        }

        if (str_starts_with($formType, 'qua_tet_')) {
            $item = $this->quaTetFromConfig($formType);
            if ($item !== null) {
                return 'Hộp quà Tết: ' . ($item['name'] ?? $formType);
            }

            return 'Hộp quà Tết';
        }

        return match ($this->booking->form_type) {
            'combo_1' => 'Combo 1',
            'combo_2' => 'Combo 2',
            'combo_cart' => 'Giỏ hàng',
            'form_1' => 'Form 1',
            'form_2' => 'Form 2',
            'form_3' => 'Form 3',
            'form_4' => 'Form hộp quà',
            default => $this->booking->form_type ?? 'Đăng ký',
        };
    }

    public function envelope()
    {
        $formType = $this->formTypeLabel();

        $replyTo = [];
        $salesInbox = config('data.email_receiver');
        if (is_string($salesInbox) && filter_var($salesInbox, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($salesInbox, 'The Best Wine');
        }
        if (! empty($this->booking->email) && filter_var($this->booking->email, FILTER_VALIDATE_EMAIL)) {
            $replyTo[] = new Address($this->booking->email, (string) $this->booking->name);
        } 
        $rawFormType = (string) ($this->booking->form_type ?? '');
        $subjectTag = match ($rawFormType) {
            'combo_1', 'form_1' => '[COMBO 1] ',
            'combo_2', 'form_2' => '[COMBO 2] ',
            'qua_tet_cart' => '[QUÀ TẾT] ',
            default => preg_match('/^qua_tet_(\d+)$/i', $rawFormType, $m)
                ? '[QUÀ TẾT ' . $m[1] . '] '
                : (str_starts_with($rawFormType, 'qua_tet_') ? '[QUÀ TẾT] ' : ''),
        };

        return new Envelope(
            from: new Address(
                (string) config('mail.from.address', config('mail.mailers.smtp.username')),
                (string) config('mail.from.name', 'The Best Wine')
            ),
            replyTo: $replyTo,
            subject: "{$subjectTag} Đơn mới {$formType} - {$this->booking->name} - {$this->booking->phone}",
        );
    }

    /**
     * Get the message content definition.
     *
     * @return \Illuminate\Mail\Mailables\Content
     */
    
 
    /**
     * Đọc combo từ config/data.php; thiếu config (VPS cũ, chưa deploy file) vẫn không throw.
     */
    protected function quaTetFromConfig(string $code): ?array
    {
        $item = collect(config('data.qua_tet', []))->firstWhere('code', $code);

        return is_array($item) ? $item : null;
    }

    protected function comboFromConfig(string $comboKey): array
    {
        $combo = config("data.combo.{$comboKey}");
        if (! is_array($combo)) {
            return [
                'name' => $comboKey,
                'price' => 0,
            ];
        }

        return [
            'name' => (string) ($combo['name'] ?? $comboKey),
            'price' => (int) ($combo['price'] ?? 0),
        ];
    }

    protected function defaultOrderDetailFromCombo(string $comboKey): string
    {
        $combo = $this->comboFromConfig($comboKey);
        $qty = max(1, (int) ($this->booking->count_combo ?? 1));
        $priceFormatted = number_format($combo['price'], 0, ',', '.') . ' VNĐ';

        return "{$combo['name']}: {$qty} combo ({$priceFormatted})";
    }

    public function content()
    {
        $created_at = Carbon::parse($this->booking->created_at ?? now())->format('Y-m-d H:i'); 
        $isProductOrder = str_starts_with((string) $this->booking->form_type, 'product_')
            || $this->booking->form_type === 'product_cart';
        $data = [
            'customerName' => $this->booking->name ?? '',
            'form_type' => $this->formTypeLabel(),
            'created_at' => $created_at,
            'phone' => $this->booking->phone ?? '',
            'address' => $this->booking->address ?? '',
            'email' => $this->booking->email,
            'form' => $this->booking->form_type ?? '',
            'note' => $this->booking->note ,  
            'count_combo' => $this->booking->count_combo ?? 1,
        ]; 
        return new Content(
            view: $isProductOrder ? 'emails.product-booking' : 'emails.booking',
            text: $isProductOrder ? 'emails.product-booking-text' : 'emails.booking-text',
            with: $data
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array
     */
    public function attachments()
    {
        return [];
    }
}
