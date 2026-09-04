<?php
// Printable quotation preview - standalone page (no dashboard chrome) so it can
// be printed / saved as PDF directly from the browser.
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/includes/permissions.php';
require_once __DIR__ . '/includes/quotation_tables.php';
require_login_and_permission('quotes');
ensure_quotation_tables($pdo);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM quotations WHERE id = ?");
$stmt->execute([$id]);
$quotation = $stmt->fetch();
if (!$quotation) { die("Quotation not found."); }

$stmt = $pdo->prepare("SELECT * FROM quotation_lines WHERE quotation_id = ? ORDER BY id");
$stmt->execute([$id]);
$lines = $stmt->fetchAll();

$subtotal = 0;
foreach ($lines as $l) $subtotal += $l['quantity'] * $l['unit_price'];
$vat   = $subtotal * $quotation['tax_percent'] / 100;
$total = $subtotal + $vat;

$q_number = quotation_number($id);

// Company block from site settings
$logo    = !empty($site_settings['site_logo']) ? '../' . $site_settings['site_logo'] : '../logo.png';
$address = $site_settings['contact_address'] ?? '';
$phone1  = $site_settings['contact_phone_1'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $q_number; ?> - <?php echo htmlspecialchars($quotation['company_name']); ?> - <?php echo htmlspecialchars(SITE_TITLE); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1" rel="stylesheet" />
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Manrope', sans-serif; background: #e5e7eb; color: #1e293b; font-size: 14px; }

        .toolbar {
            position: sticky; top: 0; z-index: 10; background: #ffffff; border-bottom: 1px solid #e5e7eb;
            padding: 12px 24px; display: flex; align-items: center; gap: 12px;
        }
        .toolbar .spacer { flex: 1; }
        .btn {
            display: inline-flex; align-items: center; gap: 6px; padding: 10px 20px; border-radius: 8px;
            font-weight: 800; font-size: 12px; text-transform: uppercase; letter-spacing: 0.05em;
            text-decoration: none; cursor: pointer; border: 1px solid #e5e7eb; background: #fff; color: #64748b;
            font-family: inherit; transition: all .15s;
        }
        .btn:hover { color: #1e293b; border-color: #ea580c; }
        .btn.primary { background: #ea580c; border-color: #ea580c; color: #fff; box-shadow: 0 4px 14px rgba(234,88,12,.25); }
        .btn.primary:hover { filter: brightness(1.08); }
        .btn .material-symbols-outlined { font-size: 18px; }

        .sheet {
            width: 210mm; min-height: 297mm; margin: 24px auto; background: #fff; padding: 18mm 16mm;
            box-shadow: 0 10px 40px rgba(0,0,0,.15);
        }

        .doc-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 20px; border-bottom: 3px solid #ea580c; }
        .doc-head img { max-height: 64px; max-width: 220px; object-fit: contain; }
        .doc-head .company { font-size: 12px; color: #64748b; margin-top: 8px; line-height: 1.5; }
        .doc-title { text-align: right; }
        .doc-title h1 { font-size: 30px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #ea580c; }
        .doc-title .num { font-size: 15px; font-weight: 800; margin-top: 4px; }
        .doc-title .meta { font-size: 12px; color: #64748b; margin-top: 6px; line-height: 1.6; }

        .parties { display: flex; gap: 24px; margin: 24px 0; }
        .party { flex: 1; background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 10px; padding: 14px 18px; }
        .party h3 { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #ea580c; margin-bottom: 8px; }
        .party p { line-height: 1.6; }
        .party .name { font-weight: 800; font-size: 15px; }
        .party .muted { color: #64748b; font-size: 12.5px; }

        table.items { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.items th {
            background: #fff7ed; color: #9a3412; font-size: 10.5px; text-transform: uppercase; letter-spacing: .08em;
            padding: 10px 12px; text-align: left; border-bottom: 2px solid #fdba74;
        }
        table.items th.r, table.items td.r { text-align: right; }
        table.items th.c, table.items td.c { text-align: center; }
        table.items td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        table.items td .code { display: block; font-family: ui-monospace, monospace; font-size: 11px; color: #9a3412; margin-top: 2px; }
        table.items tr:nth-child(even) td { background: #fcfcfd; }

        .totals { margin-top: 18px; margin-left: auto; width: 280px; }
        .totals .row { display: flex; justify-content: space-between; padding: 7px 12px; font-size: 13.5px; }
        .totals .row span:first-child { color: #64748b; font-weight: 700; }
        .totals .grand { background: #ea580c; color: #fff; border-radius: 8px; margin-top: 6px; padding: 12px; font-weight: 800; font-size: 16px; }
        .totals .grand span:first-child { color: #fff; text-transform: uppercase; font-size: 12px; letter-spacing: .06em; align-self: center; }

        .notes { margin-top: 28px; padding: 14px 18px; background: #f8fafc; border-left: 4px solid #ea580c; border-radius: 0 8px 8px 0; }
        .notes h3 { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #ea580c; margin-bottom: 6px; }
        .notes p { color: #475569; font-size: 12.5px; line-height: 1.7; white-space: pre-line; }

        .signatures { display: flex; gap: 40px; margin-top: 48px; page-break-inside: avoid; }
        .sig { flex: 1; }
        .sig h3 { font-size: 10px; text-transform: uppercase; letter-spacing: .1em; color: #ea580c; margin-bottom: 4px; }
        .sig .who { font-weight: 800; font-size: 13.5px; }
        .sig .muted { color: #64748b; font-size: 12px; }
        .sig .line { border-top: 1.5px solid #94a3b8; margin-top: 64px; padding-top: 6px; font-size: 11px; color: #64748b; display: flex; justify-content: space-between; }

        .doc-foot { margin-top: 40px; padding-top: 14px; border-top: 1px solid #e5e7eb; display: flex; justify-content: space-between; font-size: 11px; color: #94a3b8; }

        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
            @page { size: A4; margin: 14mm; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a href="quotes" class="btn"><span class="material-symbols-outlined">arrow_back</span> Back</a>
    <a href="quote_form?id=<?php echo $id; ?>" class="btn"><span class="material-symbols-outlined">edit</span> Edit</a>
    <div class="spacer"></div>
    <button onclick="window.print()" class="btn primary"><span class="material-symbols-outlined">download</span> Download PDF / Print</button>
</div>

<div class="sheet">
    <!-- Header -->
    <div class="doc-head">
        <div>
            <img src="<?php echo htmlspecialchars($logo); ?>" alt="<?php echo htmlspecialchars(SITE_TITLE); ?>">
            <div class="company">
                <strong style="color:#1e293b;"><?php echo htmlspecialchars(SITE_TITLE); ?></strong><br>
                <?php if ($address !== ''): ?><?php echo nl2br(htmlspecialchars($address)); ?><br><?php endif; ?>
                <?php if ($phone1 !== ''): ?><?php echo htmlspecialchars($phone1); ?> &nbsp;·&nbsp; <?php endif; ?>
                <?php if (defined('EMAIL') && EMAIL !== ''): ?><?php echo htmlspecialchars(EMAIL); ?><?php endif; ?>
            </div>
        </div>
        <div class="doc-title">
            <h1>Quotation</h1>
            <div class="num"><?php echo $q_number; ?></div>
            <div class="meta">
                Date: <strong><?php echo date('M j, Y', strtotime($quotation['created_at'])); ?></strong><br>
                <?php if ($quotation['valid_until']): ?>Valid until: <strong><?php echo date('M j, Y', strtotime($quotation['valid_until'])); ?></strong><?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Parties -->
    <div class="parties">
        <div class="party">
            <h3>Quotation For</h3>
            <p class="name"><?php echo htmlspecialchars($quotation['company_name']); ?></p>
            <?php if (!empty($quotation['contact_name'])): ?><p class="muted"><?php echo htmlspecialchars($quotation['contact_name']); ?></p><?php endif; ?>
            <?php if (!empty($quotation['email'])): ?><p class="muted"><?php echo htmlspecialchars($quotation['email']); ?></p><?php endif; ?>
            <?php if (!empty($quotation['phone'])): ?><p class="muted"><?php echo htmlspecialchars($quotation['phone']); ?></p><?php endif; ?>
        </div>
        <div class="party">
            <h3>Prepared By</h3>
            <p class="name"><?php echo htmlspecialchars(SITE_TITLE); ?></p>
            <?php if (!empty($quotation['created_by'])): ?><p class="muted">Sales: <?php echo htmlspecialchars($quotation['created_by']); ?></p><?php endif; ?>
            <?php if (defined('EMAIL') && EMAIL !== ''): ?><p class="muted"><?php echo htmlspecialchars(EMAIL); ?></p><?php endif; ?>
            <?php if ($phone1 !== ''): ?><p class="muted"><?php echo htmlspecialchars($phone1); ?></p><?php endif; ?>
        </div>
    </div>

    <!-- Items -->
    <table class="items">
        <thead>
            <tr>
                <th style="width:34px;">#</th>
                <th>Item</th>
                <th class="c" style="width:70px;">Qty</th>
                <th class="r" style="width:110px;">Unit Price</th>
                <th class="r" style="width:120px;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $i => $l): ?>
            <tr>
                <td><?php echo $i + 1; ?></td>
                <td>
                    <strong><?php echo htmlspecialchars($l['item_name']); ?></strong>
                    <?php if (!empty($l['item_code'])): ?><span class="code"><?php echo htmlspecialchars($l['item_code']); ?></span><?php endif; ?>
                </td>
                <td class="c"><?php echo (int)$l['quantity']; ?></td>
                <td class="r"><?php echo CURRENCY . number_format($l['unit_price'], 2); ?></td>
                <td class="r"><strong><?php echo CURRENCY . number_format($l['quantity'] * $l['unit_price'], 2); ?></strong></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals">
        <div class="row"><span>Subtotal</span><span><?php echo CURRENCY . number_format($subtotal, 2); ?></span></div>
        <?php if ((float)$quotation['tax_percent'] > 0): ?>
        <div class="row"><span>VAT (<?php echo rtrim(rtrim(number_format($quotation['tax_percent'], 2), '0'), '.'); ?>%)</span><span><?php echo CURRENCY . number_format($vat, 2); ?></span></div>
        <?php endif; ?>
        <div class="row grand"><span>Grand Total</span><span><?php echo CURRENCY . number_format($total, 2); ?></span></div>
    </div>

    <?php if (!empty($quotation['notes'])): ?>
    <div class="notes">
        <h3>Notes</h3>
        <p><?php echo htmlspecialchars($quotation['notes']); ?></p>
    </div>
    <?php endif; ?>

    <?php if (!empty($quotation['terms'])): ?>
    <div class="notes">
        <h3>Terms &amp; Conditions</h3>
        <p><?php echo htmlspecialchars($quotation['terms']); ?></p>
    </div>
    <?php endif; ?>

    <!-- Signatures -->
    <div class="signatures">
        <div class="sig">
            <h3>Prepared By</h3>
            <p class="who"><?php echo htmlspecialchars(SITE_TITLE); ?></p>
            <?php if (!empty($quotation['created_by'])): ?><p class="muted"><?php echo htmlspecialchars($quotation['created_by']); ?></p><?php endif; ?>
            <div class="line"><span>Authorized Signature &amp; Stamp</span><span>Date</span></div>
        </div>
        <div class="sig">
            <h3>Accepted By (Customer)</h3>
            <p class="who"><?php echo htmlspecialchars($quotation['company_name']); ?></p>
            <p class="muted">Name: <?php echo htmlspecialchars($quotation['contact_name'] ?: '____________________'); ?></p>
            <div class="line"><span>Signature &amp; Stamp</span><span>Date</span></div>
        </div>
    </div>

    <div class="doc-foot">
        <span><?php echo htmlspecialchars(SITE_TITLE); ?> — <?php echo $q_number; ?></span>
        <span>Generated on <?php echo date('M j, Y'); ?></span>
    </div>
</div>

</body>
</html>
