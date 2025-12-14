<?php
session_start();
if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: checkout.php");
    exit;
}

$order_id = $_GET['order_id'];
$amount = $_GET['amount'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JazzCash Payment | AR-innovation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-md mx-auto bg-white rounded-lg shadow-md p-6">
            <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">
                <i class="fas fa-mobile-alt text-green-600"></i> JazzCash Payment
            </h1>
            
            <div class="text-center mb-6">
                <p class="text-lg font-semibold">Amount to Pay: <span class="text-green-600">Rs <?= number_format($amount, 2) ?></span></p>
                <p class="text-sm text-gray-600">Order #<?= $order_id ?></p>
            </div>

            <div class="text-center mb-6">
                <h3 class="font-semibold mb-2">Scan QR Code with JazzCash App</h3>
                <div class="qr-code mx-auto w-64 h-64 border-2 border-gray-300 rounded-lg p-4 bg-white">
                    <!-- Replace this with your actual JazzCash QR code -->
                    <img src="../uploads/payment/qr_jazzcash.png" alt="JazzCash QR Code" 
                         class="w-full h-full object-contain">
                </div>
                <p class="text-sm text-gray-600 mt-2">Or send payment to: 0300-1234567</p>
            </div>

            <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 mb-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <i class="fas fa-info-circle text-yellow-400"></i>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm text-yellow-700">
                            <strong>Important:</strong> After payment, you'll receive a Transaction ID via SMS. Enter it below to verify your payment.
                        </p>
                    </div>
                </div>
            </div>

            <form id="payment-form">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Transaction ID *</label>
                    <input type="text" name="transaction_id" required 
                           class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-green-500"
                           placeholder="Enter JC1234567890">
                    <p class="text-xs text-gray-500 mt-1">Found in your JazzCash transaction history or SMS</p>
                </div>

                <button type="button" onclick="verifyPayment()" 
                        class="w-full bg-green-600 text-white py-3 px-4 rounded-md font-semibold hover:bg-green-700 transition duration-200 mb-2">
                    <i class="fas fa-check-circle mr-2"></i> Verify Payment
                </button>

                <button type="button" onclick="cancelPayment()" 
                        class="w-full bg-gray-500 text-white py-3 px-4 rounded-md font-semibold hover:bg-gray-600 transition duration-200">
                    <i class="fas fa-times mr-2"></i> Cancel Payment
                </button>
            </form>

            <div id="message" class="mt-4 hidden"></div>
        </div>
    </div>

    <script>
        function verifyPayment() {
            const transactionId = document.querySelector('input[name="transaction_id"]').value.trim();
            const messageDiv = document.getElementById('message');

            if (!transactionId) {
                showMessage('Please enter Transaction ID', 'error');
                return;
            }

            showMessage('Verifying payment... Please wait.', 'info');

            // Verify payment
            fetch('../includes/jazzcash_verify.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=verify_payment&order_id=<?= $order_id ?>&transaction_id=${transactionId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message + ' Redirecting...', 'success');
                    setTimeout(() => {
                        window.location.href = 'order_success.php?id=<?= $order_id ?>';
                    }, 2000);
                } else {
                    showMessage(data.message, 'error');
                }
            })
            .catch(error => {
                showMessage('Network error. Please try again.', 'error');
            });
        }

        function cancelPayment() {
            if (confirm('Are you sure you want to cancel this payment?')) {
                window.location.href = 'checkout.php';
            }
        }

        function showMessage(text, type) {
            const messageDiv = document.getElementById('message');
            messageDiv.className = `mt-4 p-3 rounded-md ${
                type === 'error' ? 'bg-red-100 text-red-700 border border-red-200' :
                type === 'success' ? 'bg-green-100 text-green-700 border border-green-200' :
                'bg-blue-100 text-blue-700 border border-blue-200'
            }`;
            messageDiv.innerHTML = `<i class="fas fa-${type === 'error' ? 'exclamation-triangle' : type === 'success' ? 'check-circle' : 'info-circle'} mr-2"></i> ${text}`;
            messageDiv.classList.remove('hidden');
        }
    </script>
</body>
</html>