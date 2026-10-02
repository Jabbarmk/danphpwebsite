<?php
/**
 * Simple SMTP mailer — no external dependencies.
 * Falls back to PHP mail() if SMTP_HOST is not configured.
 */
function send_email(string $to, string $to_name, string $subject, string $html_body): bool {
    if (SMTP_HOST) {
        return _smtp_send($to, $to_name, $subject, $html_body);
    }
    // PHP mail() fallback
    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM . ">\r\n";
    return mail($to, $subject, $html_body, $headers);
}

function _smtp_send(string $to, string $to_name, string $subject, string $html_body): bool {
    $host = SMTP_HOST;
    $port = SMTP_PORT;
    $user = SMTP_USER;
    $pass = SMTP_PASS;
    $from = SMTP_FROM;
    $from_name = SMTP_FROM_NAME;

    // Build raw message
    $boundary = md5(uniqid());
    $date = date('r');
    $msg_id = '<' . uniqid() . '@' . (parse_url('http://' . $host, PHP_URL_HOST) ?? 'mail') . '>';

    $raw  = "Date: $date\r\n";
    $raw .= "Message-ID: $msg_id\r\n";
    $raw .= "From: =?UTF-8?B?" . base64_encode($from_name) . "?= <$from>\r\n";
    $raw .= "To: =?UTF-8?B?" . base64_encode($to_name) . "?= <$to>\r\n";
    $raw .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $raw .= "MIME-Version: 1.0\r\n";
    $raw .= "Content-Type: text/html; charset=UTF-8\r\n";
    $raw .= "Content-Transfer-Encoding: base64\r\n\r\n";
    $raw .= chunk_split(base64_encode($html_body));

    // Use TLS (port 587) or SSL (port 465)
    $context = stream_context_create(['ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
        'allow_self_signed' => true,
    ]]);

    $prefix = ($port == 465) ? 'ssl://' : '';
    $conn = @stream_socket_client("{$prefix}{$host}:{$port}", $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $context);
    if (!$conn) return false;

    $read = function() use ($conn) { return fgets($conn, 512); };
    $write = function(string $cmd) use ($conn) { fwrite($conn, $cmd . "\r\n"); };

    $read(); // 220 greeting

    // EHLO
    $write("EHLO " . gethostname());
    $caps = '';
    while (($line = $read()) !== false) {
        $caps .= $line;
        if ($line[3] === ' ') break; // last line of EHLO response
    }

    // STARTTLS for port 587
    if ($port == 587) {
        $write("STARTTLS");
        $read();
        stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        $write("EHLO " . gethostname());
        while (($line = $read()) !== false) {
            if ($line[3] === ' ') break;
        }
    }

    // AUTH LOGIN
    $write("AUTH LOGIN");
    $read();
    $write(base64_encode($user));
    $read();
    $write(base64_encode($pass));
    $resp = $read();
    if (strpos($resp, '235') === false) { fclose($conn); return false; }

    // Send envelope
    $write("MAIL FROM:<$from>");
    $read();
    $write("RCPT TO:<$to>");
    $read();
    $write("DATA");
    $read();
    $write($raw . "\r\n.");
    $resp = $read();
    $write("QUIT");
    fclose($conn);

    return strpos($resp, '250') !== false;
}

function email_order_admin(int $order_id, array $order, array $items): void {
    $subject = "New Order #$order_id — " . SITE_TITLE;
    $body = _order_email_html($order_id, $order, $items, true);
    if (!empty(EMAIL)) {
        send_email(EMAIL, 'Admin', $subject, $body);
    }
    if (!empty(ORDER_CC_EMAIL) && ORDER_CC_EMAIL !== EMAIL) {
        send_email(ORDER_CC_EMAIL, 'Order CC', $subject, $body);
    }
}

function email_order_customer(int $order_id, array $order, array $items): void {
    $subject = "Your Order #$order_id — " . SITE_TITLE;
    $body = _order_email_html($order_id, $order, $items, false);
    send_email($order['customer_email'], $order['customer_name'], $subject, $body);
}

/**
 * Email everyone who subscribed to a "notify me" alert for this product.
 * Called from the dashboard when a product's stock goes from 0 back to
 * positive. Each alert is only ever sent once (notified_at gets stamped).
 */
function email_stock_alerts(PDO $pdo, array $product): int {
    try {
        $stmt = $pdo->prepare("SELECT * FROM stock_alerts WHERE product_id = ? AND notified_at IS NULL");
        $stmt->execute([$product['id']]);
        $alerts = $stmt->fetchAll();
    } catch (PDOException $e) {
        return 0;
    }
    if (!$alerts) return 0;

    $title = SITE_TITLE;
    $name  = htmlspecialchars($product['name']);
    $price = CURRENCY . number_format($product['sale_price'] ?: $product['price'], 2);
    $link  = 'https://daralnahdatrading.com/product?id=' . (int)$product['id'];
    $subject = $product['name'] . " is back in stock — " . SITE_TITLE;
    $body = "<!DOCTYPE html><html><body style='font-family:sans-serif;background:#f5f5f5;margin:0;padding:20px;'>
    <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08);'>
        <div style='background:#9a3412;padding:24px 32px;'>
            <h1 style='color:#fff;margin:0;font-size:22px;'>{$title}</h1>
            <p style='color:#fed7aa;margin:4px 0 0;font-size:14px;'>Back in Stock</p>
        </div>
        <div style='padding:32px;'>
            <p style='color:#555;'>Good news! The product you asked to be notified about is available again:</p>
            <h2 style='color:#9a3412;margin:16px 0 4px;'>{$name}</h2>
            <p style='color:#333;font-weight:bold;font-size:18px;margin:0 0 20px;'>{$price}</p>
            <a href='{$link}' style='display:inline-block;background:#ea580c;color:#fff;text-decoration:none;font-weight:bold;padding:12px 28px;border-radius:999px;'>Shop Now</a>
            <p style='color:#999;font-size:12px;margin-top:24px;'>Stock is limited - order soon to avoid missing out again.</p>
        </div>
        <div style='background:#f9f9f9;padding:16px 32px;text-align:center;font-size:12px;color:#aaa;'>
            &copy; " . date('Y') . " {$title}. All rights reserved.
        </div>
    </div></body></html>";

    $mark = $pdo->prepare("UPDATE stock_alerts SET notified_at = NOW() WHERE id = ?");
    $sent = 0;
    foreach ($alerts as $a) {
        if (send_email($a['email'], $a['email'], $subject, $body)) $sent++;
        $mark->execute([$a['id']]); // one shot per subscription either way
    }
    return $sent;
}

function email_quote_admin(int $quote_id, array $quote, array $items): void {
    $subject = "Quotation Request #$quote_id — " . SITE_TITLE;
    $body = _quote_email_html($quote_id, $quote, $items, true);
    // Admin copy goes to the Order CC address, falling back to the contact email
    if (!empty(ORDER_CC_EMAIL)) {
        send_email(ORDER_CC_EMAIL, 'Admin', $subject, $body);
    } elseif (!empty(EMAIL)) {
        send_email(EMAIL, 'Admin', $subject, $body);
    }
}

function email_quote_customer(int $quote_id, array $quote, array $items): void {
    $subject = "Your Quotation Request #$quote_id — " . SITE_TITLE;
    $body = _quote_email_html($quote_id, $quote, $items, false);
    send_email($quote['email'], $quote['company_name'], $subject, $body);
}

function _quote_email_html(int $quote_id, array $quote, array $items, bool $is_admin): string {
    $title = SITE_TITLE;
    $note = $is_admin
        ? "<p style='color:#555;'>A new wholesale quotation request has been submitted. Please review it in your dashboard and reply with pricing.</p>"
        : "<p style='color:#555;'>Thank you for your quotation request! Our sales team will review it and get back to you with pricing shortly.</p>";

    $rows = '';
    foreach ($items as $item) {
        $code_cell = !empty($item['item_code'])
            ? "<span style='display:block;font-family:monospace;font-size:11px;color:#9a3412;'>" . htmlspecialchars($item['item_code']) . "</span>"
            : '';
        $rows .= "<tr>
            <td style='padding:8px 12px;border-bottom:1px solid #eee;'>" . htmlspecialchars($item['product_name']) . $code_cell . "</td>
            <td style='padding:8px 12px;border-bottom:1px solid #eee;text-align:center;'>" . (int)$item['quantity'] . "</td>
        </tr>";
    }

    $message_block = '';
    if (!empty($quote['message'])) {
        $message_block = "<h3 style='color:#9a3412;margin-top:24px;'>Message</h3>
            <p style='font-size:14px;color:#333;background:#fff7ed;border:1px solid #fed7aa;border-radius:6px;padding:12px;'>"
            . nl2br(htmlspecialchars($quote['message'])) . "</p>";
    }

    return "<!DOCTYPE html><html><body style='font-family:sans-serif;background:#f5f5f5;margin:0;padding:20px;'>
    <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08);'>
        <div style='background:#9a3412;padding:24px 32px;'>
            <h1 style='color:#fff;margin:0;font-size:22px;'>{$title}</h1>
            <p style='color:#fed7aa;margin:4px 0 0;font-size:14px;'>Quotation Request — #{$quote_id}</p>
        </div>
        <div style='padding:32px;'>
            {$note}
            <h3 style='color:#9a3412;margin-top:24px;'>Contact Details</h3>
            <table style='width:100%;font-size:14px;color:#333;border-collapse:collapse;'>
                <tr><td style='padding:4px 0;color:#888;width:140px;'>Company</td><td>" . htmlspecialchars($quote['company_name']) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Contact Person</td><td>" . htmlspecialchars($quote['contact_name'] ?? '') . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Email</td><td>" . htmlspecialchars($quote['email']) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Mobile</td><td>" . htmlspecialchars($quote['phone']) . "</td></tr>
            </table>
            {$message_block}
            <h3 style='color:#9a3412;margin-top:24px;'>Requested Items</h3>
            <table style='width:100%;border-collapse:collapse;font-size:14px;'>
                <thead><tr style='background:#fff7ed;'>
                    <th style='padding:8px 12px;text-align:left;color:#9a3412;'>Product</th>
                    <th style='padding:8px 12px;text-align:center;color:#9a3412;'>Qty</th>
                </tr></thead>
                <tbody>{$rows}</tbody>
            </table>
        </div>
        <div style='background:#f9f9f9;padding:16px 32px;text-align:center;font-size:12px;color:#aaa;'>
            &copy; " . date('Y') . " {$title}. All rights reserved.
        </div>
    </div></body></html>";
}

function _order_email_html(int $order_id, array $order, array $items, bool $is_admin): string {
    $title = SITE_TITLE;
    $currency = CURRENCY;
    $note = $is_admin
        ? "<p style='color:#555;'>A new order has been placed. Please review it in your dashboard.</p>"
        : "<p style='color:#555;'>Thank you for your order! We'll be in touch shortly.</p>";

    $rows = '';
    foreach ($items as $item) {
        $code_cell = !empty($item['product']['item_code'])
            ? "<span style='display:block;font-family:monospace;font-size:11px;color:#1e3a8a;'>" . htmlspecialchars($item['product']['item_code']) . "</span>"
            : '';
        $rows .= "<tr>
            <td style='padding:8px 12px;border-bottom:1px solid #eee;'>" . htmlspecialchars($item['product']['name']) . $code_cell . "</td>
            <td style='padding:8px 12px;border-bottom:1px solid #eee;text-align:center;'>" . $item['qty'] . "</td>
            <td style='padding:8px 12px;border-bottom:1px solid #eee;text-align:right;'>{$currency}" . number_format($item['price'] * $item['qty'], 2) . "</td>
        </tr>";
    }

    return "<!DOCTYPE html><html><body style='font-family:sans-serif;background:#f5f5f5;margin:0;padding:20px;'>
    <div style='max-width:600px;margin:0 auto;background:#fff;border-radius:8px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,.08);'>
        <div style='background:#1e3a8a;padding:24px 32px;'>
            <h1 style='color:#fff;margin:0;font-size:22px;'>{$title}</h1>
            <p style='color:#8fbc8f;margin:4px 0 0;font-size:14px;'>Order Confirmation — #{$order_id}</p>
        </div>
        <div style='padding:32px;'>
            {$note}
            <h3 style='color:#1e3a8a;margin-top:24px;'>Customer Details</h3>
            <table style='width:100%;font-size:14px;color:#333;border-collapse:collapse;'>
                <tr><td style='padding:4px 0;color:#888;width:140px;'>Name</td><td>" . htmlspecialchars($order['customer_name']) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Email</td><td>" . htmlspecialchars($order['customer_email']) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Phone</td><td>" . htmlspecialchars($order['customer_phone']) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Address</td><td>" . nl2br(htmlspecialchars($order['address'])) . "</td></tr>
                <tr><td style='padding:4px 0;color:#888;'>Payment</td><td>" . ucfirst($order['payment']) . "</td></tr>
            </table>
            <h3 style='color:#1e3a8a;margin-top:24px;'>Order Items</h3>
            <table style='width:100%;border-collapse:collapse;font-size:14px;'>
                <thead><tr style='background:#f0f4ff;'>
                    <th style='padding:8px 12px;text-align:left;color:#1e3a8a;'>Product</th>
                    <th style='padding:8px 12px;text-align:center;color:#1e3a8a;'>Qty</th>
                    <th style='padding:8px 12px;text-align:right;color:#1e3a8a;'>Total</th>
                </tr></thead>
                <tbody>{$rows}</tbody>
                <tfoot><tr>
                    <td colspan='2' style='padding:12px;text-align:right;font-weight:bold;color:#1e3a8a;'>Order Total:</td>
                    <td style='padding:12px;text-align:right;font-weight:bold;color:#1e3a8a;font-size:16px;'>{$currency}" . number_format($order['total_amount'], 2) . "</td>
                </tr></tfoot>
            </table>
        </div>
        <div style='background:#f9f9f9;padding:16px 32px;text-align:center;font-size:12px;color:#aaa;'>
            &copy; " . date('Y') . " {$title}. All rights reserved.
        </div>
    </div></body></html>";
}
