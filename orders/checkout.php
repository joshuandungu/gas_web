<div class="content py-3">
    <div class="card card-outline card-primary shadow rounded-0">
        <div class="card-header">
            <h5 class="card-title mb-0">Checkout</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <!-- LEFT: Summary -->
                <div class="col-md-6 mb-3">
                    <div class="card shadow-sm rounded-0">
                        <div class="card-header bg-light">
                            <h6 class="mb-0 text-center"><b>Order Summary</b></h6>
                        </div>
                        <div class="card-body p-2" id="summary">
                            <?php 
                            $gtotal = 0;
                            $vendors = $conn->query("SELECT * FROM `vendor_list` 
                                WHERE id IN (SELECT vendor_id FROM product_list WHERE id IN (
                                    SELECT product_id FROM `cart_list` WHERE client_id ='{$_settings->userdata('id')}'
                                )) ORDER BY `shop_name` ASC");
                            while($vrow=$vendors->fetch_assoc()):    
                                $vtotal = $conn->query("SELECT SUM(c.quantity * p.price) 
                                    FROM `cart_list` c 
                                    INNER JOIN product_list p ON c.product_id = p.id 
                                    WHERE c.client_id = '{$_settings->userdata('id')}' 
                                    AND p.vendor_id = '{$vrow['id']}'")->fetch_array()[0];   
                                $vtotal = $vtotal > 0 ? $vtotal : 0;
                                $gtotal += $vtotal;
                            ?>
                            <div class="d-flex justify-content-between border-bottom py-1 item">
                                <span class="text-muted"><small><?= $vrow['code']." - ".$vrow['shop_name'] ?></small></span>
                                <b><?= format_num($vtotal) ?></b>
                            </div>
                            <?php endwhile; ?>

                            <div class="d-flex justify-content-between border-top pt-2 mt-2">
                                <span class="h6 text-muted">Grand Total</span>
                                <span class="h5" id="total"><b><?= format_num($gtotal) ?></b></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- RIGHT: Checkout Form -->
                <div class="col-md-6">
                    <div class="card shadow-sm rounded-0">
                        <div class="card-header bg-light">
                            <h6 class="mb-0">Payment & Delivery</h6>
                        </div>
                        <div class="card-body">
                            <form action="" id="checkout-form">
                                <div class="form-group">
                                    <label for="client_id">Client ID</label>
                                    <input type="text" name="client_id" id="client_id" 
                                           class="form-control rounded-0" 
                                           value="<?= $_settings->userdata('id') ?>" readonly required>
                                </div>
                                <div class="form-group">
                                    <label for="amount">Total Amount (Ksh)</label>
                                    <input type="text" name="amount" id="amount" 
                                           class="form-control rounded-0" 
                                           value="<?= $gtotal ?>" readonly required>
                                </div>

                                <div class="form-group">
                                    <label for="phone">M-Pesa Phone Number</label>
                                    <input type="text" name="phone" id="phone" 
                                           class="form-control rounded-0" 
                                           placeholder="2547XXXXXXXX" required>
                                </div>

                                <div class="form-group">
                                    <label for="delivery_address">Delivery Address</label>
                                    <textarea name="delivery_address" id="delivery_address" 
                                              rows="4" class="form-control rounded-0" required><?= $_settings->userdata('address') ?></textarea>
                                </div>

                                <div class="form-group text-right">
                                    <button class="btn btn-sm bg-navy text-white rounded-0">
                                        Place Order & Pay
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div> <!-- /col-md-6 -->
            </div>
        </div>
    </div>
</div>

<script>
$('#checkout-form').submit(function(e){
    e.preventDefault()
    var _this = $(this)

    if(_this[0].checkValidity() == false){
        _this[0].reportValidity()
        return false;
    }
    if($('#summary .item').length <= 0){
        alert_toast("There is no order listed in the cart yet.",'error')
        return false;
    }

    let phone = $('#phone').val().trim()
    if(!/^2547\d{8}$/.test(phone)){
        alert_toast("Enter a valid Safaricom number (format: 2547XXXXXXXX)", "error")
        $('#phone').focus()
        return false
    }

    start_loader()
    $.ajax({
        url:_base_url_+'classes/Master.php?f=place_order',
        method:'POST',
        data:_this.serialize(),
        dataType:'json',
        success:function(resp){
            if(resp.status == 'success'){
                let order_id = resp.order_id // ✅ expect backend to return real order_id

                // ✅ Call M-Pesa STK Push
                $.ajax({
                    url:_base_url_+'mpesa/stk_push.php',
                    method:'POST',
                    data:{
                        phone: phone,
                        amount: $('#amount').val(),
                        order_id: $('#client_id').val()
                    },
                    dataType:'json',
                    success:function(payResp){
                        if(payResp.ok){
                            alert_toast("M-Pesa payment request sent. Enter PIN to confirm.","success")
                            setTimeout(()=> location.replace('./?page=products'), 3000)
                        }else{
                            alert_toast("Payment failed: "+payResp.error,'error')
                        }
                        end_loader()
                    },
                    error:function(err){
                        console.error(err)
                        alert_toast("Error while initiating payment",'error')
                        end_loader()
                    }
                })
            }else{
                alert_toast(resp.msg || "Order failed",'error')
                end_loader()
            }
        },
        error:function(err){
            console.error(err)
            alert_toast("Error while placing order",'error')
            end_loader()
        }
    })
})
</script>
