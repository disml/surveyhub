<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';
requireLogin();
$pageTitle = 'Premium Plans';
$success = isset($_GET['success']);
$cancelled = isset($_GET['cancelled']);
include 'includes/header.php';
?>
<div class="page-header">
  <h1>&#9733; Upgrade to Premium</h1>
  <p>Unlock advanced features with a premium plan.</p>
</div>
<?php if($success): ?><div class="alert alert-success">&#10003; Payment successful! Your account has been upgraded to Premium.</div><?php endif; ?>
<?php if($cancelled): ?><div class="alert alert-warning">Payment was cancelled.</div><?php endif; ?>
<?php if($_SESSION['is_premium']??0): ?>
<div class="alert alert-info">You are already a Premium member!</div>
<?php else: ?>
<div class="pricing-grid">
  <div class="pricing-card">
    <h2>Monthly</h2>
    <div class="price">$9.99<span>/mo</span></div>
    <ul>
      <li>Unlimited surveys</li>
      <li>Email invitations</li>
      <li>Advanced results</li>
      <li>CSV export</li>
      <li>Priority support</li>
    </ul>
    <div id="paypal-monthly"></div>
  </div>
  <div class="pricing-card featured">
    <div class="badge badge-premium" style="margin-bottom:12px">Best Value</div>
    <h2>Yearly</h2>
    <div class="price">$79.99<span>/yr</span></div>
    <ul>
      <li>Everything in Monthly</li>
      <li>Save 33%</li>
      <li>Custom branding</li>
      <li>File uploads 50MB</li>
      <li>Dedicated support</li>
    </ul>
    <div id="paypal-yearly"></div>
  </div>
</div>
<script src="https://www.paypal.com/sdk/js?client-id=<?=PAYPAL_CLIENT_ID?>&currency=<?=PAYPAL_CURRENCY?>"></script>
<script src="public/js/app.js"></script>
<script>
$(function(){
  renderPayPalButton('premium_month','paypal-monthly','<?=PAYPAL_CLIENT_ID?>');
  renderPayPalButton('premium_year','paypal-yearly','<?=PAYPAL_CLIENT_ID?>');
});
</script>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
