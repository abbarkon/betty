<?php
require_once 'includes/bootstrap.php';
$page_css = 'home';
include 'includes/header.php';
?>

<main class="section-padding" style="background:var(--bg-color);">

    <!-- Page Header -->
    <div class="page-header">
        <div class="container">
            <h1>Shipping & Returns</h1>
            <div class="breadcrumb">
                <a href="index.php">Home</a> / <span>Shipping & Returns</span>
            </div>
        </div>
    </div>

    <div class="container" style="max-width:900px; margin:3rem auto; padding-bottom:4rem;">

        <!-- Quick Summary Cards -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px,1fr)); gap:1.5rem; margin-bottom:3rem;">
            <div style="background:#fff; border-radius:1rem; padding:1.5rem; box-shadow:var(--shadow-md); text-align:center;">
                <i class='bx bx-package' style="font-size:2.2rem; color:var(--primary-color); display:block; margin-bottom:0.8rem;"></i>
                <h4 style="margin-bottom:0.3rem;">Free Shipping</h4>
                <p style="color:var(--text-light); font-size:0.9rem;">On all orders over ETB 500</p>
            </div>
            <div style="background:#fff; border-radius:1rem; padding:1.5rem; box-shadow:var(--shadow-md); text-align:center;">
                <i class='bx bx-time' style="font-size:2.2rem; color:var(--primary-color); display:block; margin-bottom:0.8rem;"></i>
                <h4 style="margin-bottom:0.3rem;">2–5 Business Days</h4>
                <p style="color:var(--text-light); font-size:0.9rem;">Standard delivery time</p>
            </div>
            <div style="background:#fff; border-radius:1rem; padding:1.5rem; box-shadow:var(--shadow-md); text-align:center;">
                <i class='bx bx-refresh' style="font-size:2.2rem; color:var(--primary-color); display:block; margin-bottom:0.8rem;"></i>
                <h4 style="margin-bottom:0.3rem;">30-Day Returns</h4>
                <p style="color:var(--text-light); font-size:0.9rem;">Hassle-free return policy</p>
            </div>
            <div style="background:#fff; border-radius:1rem; padding:1.5rem; box-shadow:var(--shadow-md); text-align:center;">
                <i class='bx bx-support' style="font-size:2.2rem; color:var(--primary-color); display:block; margin-bottom:0.8rem;"></i>
                <h4 style="margin-bottom:0.3rem;">24/7 Support</h4>
                <p style="color:var(--text-light); font-size:0.9rem;">We're here to help</p>
            </div>
        </div>

        <!-- Shipping Section -->
        <div style="background:#fff; border-radius:1rem; box-shadow:var(--shadow-md); overflow:hidden; margin-bottom:2rem;">
            <div style="background:var(--primary-color); padding:1.2rem 2rem; display:flex; align-items:center; gap:0.8rem;">
                <i class='bx bxs-truck' style="font-size:1.5rem; color:#fff;"></i>
                <h2 style="color:#fff; font-size:1.3rem; font-weight:600;">Shipping Information</h2>
            </div>
            <div style="padding:2rem;">

                <h3 style="color:var(--secondary-color); margin-bottom:1rem; font-size:1.05rem;">Delivery Options</h3>
                <div style="overflow-x:auto; margin-bottom:2rem;">
                    <table style="width:100%; border-collapse:collapse; font-size:0.95rem;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="padding:0.9rem 1rem; text-align:left; border-bottom:2px solid #e2e8f0; color:var(--text-light); font-weight:500;">Method</th>
                                <th style="padding:0.9rem 1rem; text-align:left; border-bottom:2px solid #e2e8f0; color:var(--text-light); font-weight:500;">Estimated Time</th>
                                <th style="padding:0.9rem 1rem; text-align:left; border-bottom:2px solid #e2e8f0; color:var(--text-light); font-weight:500;">Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:0.9rem 1rem; font-weight:500;">Standard Delivery</td>
                                <td style="padding:0.9rem 1rem; color:var(--text-light);">3–5 Business Days</td>
                                <td style="padding:0.9rem 1rem;">ETB 80</td>
                            </tr>
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:0.9rem 1rem; font-weight:500;">Express Delivery</td>
                                <td style="padding:0.9rem 1rem; color:var(--text-light);">1–2 Business Days</td>
                                <td style="padding:0.9rem 1rem;">ETB 180</td>
                            </tr>
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:0.9rem 1rem; font-weight:500;">Same-Day Delivery <span style="background:#e0e7ff; color:var(--primary-color); font-size:0.75rem; padding:0.15rem 0.5rem; border-radius:999px; font-weight:600;">Addis Ababa</span></td>
                                <td style="padding:0.9rem 1rem; color:var(--text-light);">Within 24 Hours</td>
                                <td style="padding:0.9rem 1rem;">ETB 250</td>
                            </tr>
                            <tr>
                                <td style="padding:0.9rem 1rem; font-weight:500;">Free Shipping</td>
                                <td style="padding:0.9rem 1rem; color:var(--text-light);">3–5 Business Days</td>
                                <td style="padding:0.9rem 1rem; color:#10b981; font-weight:600;">Free on orders over ETB 500</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h3 style="color:var(--secondary-color); margin-bottom:0.8rem; font-size:1.05rem;">Coverage Areas</h3>
                <p style="color:var(--text-light); margin-bottom:1rem; line-height:1.7;">We currently deliver to all major cities and towns across Ethiopia. Same-day delivery is available within Addis Ababa only. For remote areas, delivery may take up to 7 business days.</p>

                <div style="background:#f0f4ff; border-left:4px solid var(--primary-color); border-radius:0 0.5rem 0.5rem 0; padding:1rem 1.2rem;">
                    <p style="color:#3730a3; font-size:0.9rem;"><i class='bx bxs-info-circle'></i> Orders placed before <strong>2:00 PM</strong> on business days are processed the same day. Orders placed after 2:00 PM or on weekends are processed the next business day.</p>
                </div>
            </div>
        </div>

        <!-- Returns Section -->
        <div style="background:#fff; border-radius:1rem; box-shadow:var(--shadow-md); overflow:hidden; margin-bottom:2rem;">
            <div style="background:#0f172a; padding:1.2rem 2rem; display:flex; align-items:center; gap:0.8rem;">
                <i class='bx bx-undo' style="font-size:1.5rem; color:#fff;"></i>
                <h2 style="color:#fff; font-size:1.3rem; font-weight:600;">Return Policy</h2>
            </div>
            <div style="padding:2rem;">

                <p style="color:var(--text-light); margin-bottom:1.5rem; line-height:1.7;">We want you to be completely satisfied with your purchase. If you're not happy for any reason, we accept returns within <strong>30 days</strong> of delivery.</p>

                <h3 style="color:var(--secondary-color); margin-bottom:1rem; font-size:1.05rem;">Eligible Items</h3>
                <ul style="color:var(--text-light); line-height:2; padding-left:1.2rem; margin-bottom:1.5rem;">
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-check-circle' style="color:#10b981; font-size:1.1rem;"></i> Unused and in original condition</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-check-circle' style="color:#10b981; font-size:1.1rem;"></i> Original packaging and tags intact</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-check-circle' style="color:#10b981; font-size:1.1rem;"></i> Returned within 30 days of delivery</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-check-circle' style="color:#10b981; font-size:1.1rem;"></i> Accompanied by proof of purchase (order ID)</li>
                </ul>

                <h3 style="color:var(--secondary-color); margin-bottom:1rem; font-size:1.05rem;">Non-Returnable Items</h3>
                <ul style="color:var(--text-light); line-height:2; padding-left:1.2rem; margin-bottom:1.5rem;">
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-x-circle' style="color:#ef4444; font-size:1.1rem;"></i> Beauty & personal care products (opened)</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-x-circle' style="color:#ef4444; font-size:1.1rem;"></i> Perishable or consumable goods</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-x-circle' style="color:#ef4444; font-size:1.1rem;"></i> Items marked as "Final Sale"</li>
                    <li style="display:flex; align-items:center; gap:0.5rem;"><i class='bx bx-x-circle' style="color:#ef4444; font-size:1.1rem;"></i> Damaged items due to misuse</li>
                </ul>

                <h3 style="color:var(--secondary-color); margin-bottom:1rem; font-size:1.05rem;">How to Return</h3>
                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(180px,1fr)); gap:1rem; margin-bottom:1.5rem;">
                    <?php
                    $steps = [
                        ['bx bx-envelope', '1. Contact Us', 'Email or message us with your order ID and reason for return.'],
                        ['bx bx-box', '2. Pack Item', 'Securely pack the item in its original packaging.'],
                        ['bx bxs-truck', '3. Ship It', 'Drop off at any courier or we arrange a pickup.'],
                        ['bx bx-money', '4. Get Refund', 'Refund processed within 5–7 business days.'],
                    ];
                    foreach ($steps as $step): ?>
                    <div style="background:#f8fafc; border-radius:0.8rem; padding:1.2rem; text-align:center;">
                        <i class='<?php echo $step[0]; ?>' style="font-size:1.8rem; color:var(--primary-color); display:block; margin-bottom:0.6rem;"></i>
                        <h4 style="font-size:0.9rem; margin-bottom:0.4rem; color:var(--secondary-color);"><?php echo $step[1]; ?></h4>
                        <p style="font-size:0.82rem; color:var(--text-light); line-height:1.5;"><?php echo $step[2]; ?></p>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div style="background:#f0fdf4; border-left:4px solid #10b981; border-radius:0 0.5rem 0.5rem 0; padding:1rem 1.2rem;">
                    <p style="color:#166534; font-size:0.9rem;"><i class='bx bxs-info-circle'></i> Refunds are issued to the original payment method. Chapa and Stripe refunds typically appear within <strong>5–7 business days</strong>. Cash on Delivery refunds are processed via bank transfer.</p>
                </div>
            </div>
        </div>

        <!-- FAQ Section -->
        <div style="background:#fff; border-radius:1rem; box-shadow:var(--shadow-md); overflow:hidden; margin-bottom:2rem;">
            <div style="background:#334155; padding:1.2rem 2rem; display:flex; align-items:center; gap:0.8rem;">
                <i class='bx bx-help-circle' style="font-size:1.5rem; color:#fff;"></i>
                <h2 style="color:#fff; font-size:1.3rem; font-weight:600;">Frequently Asked Questions</h2>
            </div>
            <div style="padding:2rem;">
                <?php
                $faqs = [
                    ['Can I change my delivery address after placing an order?', 'Yes, as long as the order hasn\'t been shipped yet. Contact us immediately via the Contact page and we\'ll update it for you.'],
                    ['What if my item arrives damaged?', 'Take photos of the damage and contact us within 48 hours of delivery. We\'ll arrange a replacement or full refund at no extra cost.'],
                    ['Do I pay for return shipping?', 'If the return is due to our error (wrong item, defective product), we cover the return shipping. For change-of-mind returns, the customer covers shipping costs.'],
                    ['How do I track my return?', 'Once we receive your return, we\'ll send you a confirmation email. Refunds are processed within 5–7 business days after inspection.'],
                    ['Can I exchange an item instead of returning it?', 'Yes! Contact us and we\'ll arrange an exchange for a different size, color, or product of equal value.'],
                ];
                foreach ($faqs as $i => $faq): ?>
                <div class="faq-item" style="border-bottom:1px solid #f1f5f9; padding:1.2rem 0;" onclick="toggleFaq(<?php echo $i; ?>)">
                    <div style="display:flex; justify-content:space-between; align-items:center; cursor:pointer;">
                        <h4 style="font-size:0.95rem; color:var(--secondary-color); font-weight:500; padding-right:1rem;"><?php echo $faq[0]; ?></h4>
                        <i class='bx bx-chevron-down faq-icon-<?php echo $i; ?>' style="font-size:1.3rem; color:var(--text-light); flex-shrink:0; transition:transform 0.3s;"></i>
                    </div>
                    <p class="faq-answer-<?php echo $i; ?>" style="color:var(--text-light); font-size:0.9rem; line-height:1.7; margin-top:0.8rem; display:none;"><?php echo $faq[1]; ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Still need help -->
        <div style="background:linear-gradient(135deg, var(--primary-color), #7c3aed); border-radius:1rem; padding:2.5rem; text-align:center; color:#fff;">
            <i class='bx bx-support' style="font-size:2.5rem; display:block; margin-bottom:1rem;"></i>
            <h3 style="color:#fff; margin-bottom:0.5rem; font-size:1.3rem;">Still have questions?</h3>
            <p style="color:rgba(255,255,255,0.8); margin-bottom:1.5rem;">Our support team is available 24/7 to help you out.</p>
            <a href="contact.php" class="btn" style="background:#fff; color:var(--primary-color); font-weight:600; padding:0.8rem 2rem;">Contact Support</a>
        </div>

    </div>
</main>

<script>
function toggleFaq(i) {
    const answer = document.querySelector('.faq-answer-' + i);
    const icon = document.querySelector('.faq-icon-' + i);
    const isOpen = answer.style.display === 'block';
    answer.style.display = isOpen ? 'none' : 'block';
    icon.style.transform = isOpen ? '' : 'rotate(180deg)';
}
</script>

<?php include 'includes/footer.php'; ?>
