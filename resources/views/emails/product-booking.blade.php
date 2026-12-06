<!doctype html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <title>Đơn sản phẩm mới</title>
</head>

<body style="margin:0;background:#f5f5f5;color:#222;font:14px/1.6 Arial,sans-serif">
    <div style="max-width:760px;margin:24px auto;background:#fff;padding:28px;border:1px solid #eee">
        <h2 style="margin:0 0 20px;color:#8c1c2c">ĐƠN SẢN PHẨM MỚI</h2>
        <table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse">
            <tr><th align="left" style="border-bottom:1px solid #eee">Khách hàng</th><td style="border-bottom:1px solid #eee">{{ $customerName }}</td></tr>
            <tr><th align="left" style="border-bottom:1px solid #eee">Điện thoại</th><td style="border-bottom:1px solid #eee">{{ $phone }}</td></tr>
            <tr><th align="left" style="border-bottom:1px solid #eee">Địa chỉ</th><td style="border-bottom:1px solid #eee">{{ $address }}</td></tr>
            <tr><th align="left" style="border-bottom:1px solid #eee">Loại đơn</th><td style="border-bottom:1px solid #eee">{{ $form_type }}</td></tr>
            <tr><th align="left" style="vertical-align:top">Chi tiết đơn hàng</th><td style="white-space:pre-line">{{ $note }}</td></tr>
        </table>
    </div>
</body>

</html>
