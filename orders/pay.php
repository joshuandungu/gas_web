<?php
$gtotal = 0;
$vendors = $conn->query("SELECT * FROM `vendor_list` where id in (SELECT vendor_id from product_list where id in (SELECT product_id FROM `cart_list` where client_id ='{$_settings->userdata('id')}')) order by `shop_name` asc");
while($vrow=$vendors->fetch_assoc()):    
  $vtotal = $conn->query("SELECT sum(c.quantity * p.price) FROM `cart_list` c inner join product_list p on c.product_id = p.id where c.client_id = '{$_settings->userdata('id')}' and p.vendor_id = '{$vrow['id']}'")->fetch_array()[0];   
  $vtotal = $vtotal > 0 ? $vtotal : 0;
  $gtotal += $vtotal;
endwhile;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout – M-Pesa Payment</title>
  <style>
    body { font-family: system-ui, -apple-system, Segoe UI, Roboto, Ubuntu, Cantarell, 'Helvetica Neue', Arial, 'Noto Sans'; padding: 20px; }
    .card { max-width: 900px; margin: 0 auto; border: 1px solid #ddd; border-radius: 10px; }
    .card-header { padding: 16px; background: #003366; color: #fff; border-bottom: 1px solid #ddd; }
    .card-body { padding: 20px; }
    label { display:block; margin-top:10px; font-weight: 600; }
    input, textarea { width:100%; padding:10px; border:1px solid #ccc; border-radius:6px; }
    button { margin-top:16px; padding:12px 20px; background:#003366; color:#fff; border:0; border-radius:8px; cursor:pointer; }
    pre { background:#f7f7f7; padding:10px; border-radius:6px; margin-top:15px; max-height:200px; overflow:auto; }
    .summary { border-left:1px solid #ddd; padding-left:20px; }
    .row { display:flex; flex-wrap:wrap; gap:20px; }
    .col-md-8 { flex:2; }
    .col-md-4 { flex:1; }
  </style>
</head>
<body>
  <div class="card shadow">
    <div class="card-header">
      <h2>Checkout</h2>
    </div>
    <div class="card-body">
      <div class="row">
        <!-- Checkout Form -->
        <div class="col-md-8">
          <form id="checkout-form">
            <label for="mpesa_number">M-Pesa Phone Number</label>
            <input type="text" name="mpesa_number" id="mpesa_number" placeholder="2547XXXXXXXX" required>

            <label for="delivery_address">Delivery Address</label>
            <textarea name="delivery_address" id="delivery_address" rows="4" required><?= $_settings->userdata('address') ?></textarea>

            <input type="hidden" name="amount" value="<?= $gtotal ?>">

            <button type="submit">Place Order & Pay with M-Pesa</button>
          </form>

          <h3>Payment Response</h3>
          <pre id="resp">—</pre>
          <p><small>For sandbox testing, use a test MSISDN from Daraja documentation.</small></p>
        </div>

        <!-- Cart Summary -->
        <div class="col-md-4 summary">
          <h3>Order Summary</h3>
          <?php 
          $gtotal = 0;
          $vendors = $conn->query("SELECT * FROM `vendor_list` where id in (SELECT vendor_id from product_list where id in (SELECT product_id FROM `cart_list` where client_id ='{$_settings->userdata('id')}')) order by `shop_name` asc");
          while($vrow=$vendors->fetch_assoc()):    
          $vtotal = $conn->query("SELECT sum(c.quantity * p.price) FROM `cart_list` c inner join product_list p on c.product_id = p.id where c.client_id = '{$_settings->userdata('id')}' and p.vendor_id = '{$vrow['id']}'")->fetch_array()[0];   
          $vtotal = $vtotal > 0 ? $vtotal : 0;
          $gtotal += $vtotal;
          ?>
          <div>
            <b><?= $vrow['code']." - ".$vrow['shop_name'] ?></b>
            <span style="float:right;"><?= format_num($vtotal) ?></span>
          </div>
          <?php endwhile; ?>
          <hr>
          <div><b>Grand Total</b> <span style="float:right;"><?= format_num($gtotal) ?></span></div>
        </div>
      </div>
    </div>
  </div>

<script>
const form = document.getElementById('checkout-form');
const resp = document.getElementById('resp');

form.addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(form);
  const body = new URLSearchParams(fd).toString();
  resp.textContent = 'Starting M-Pesa STK push...';
  try {
    const r = await fetch('public/initiate_stk.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body
    });
    const j = await r.json();
    resp.textContent = JSON.stringify(j, null, 2);
  } catch (err) {
    resp.textContent = 'Error: ' + err.message;
  }
});
</script>
</body>
</html>
