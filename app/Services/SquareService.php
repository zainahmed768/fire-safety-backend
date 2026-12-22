<?php

// app/Services/SquareService.php

namespace App\Services;

use App\Models\Booking;
use Square\Environment;
use Square\Models\Money;
use Square\Models\RefundPaymentRequest;
use Square\SquareClient;
use Square\Exceptions\ApiException;
use Square\Models\CreatePaymentRequest;

class SquareService
{
    protected $client;

    public function __construct()
    {
        $this->client = new SquareClient([
            'accessToken' => env('SQUARE_ACCESS_TOKEN'),
            'environment' => env('SQUARE_ENVIRONMENT', Environment::SANDBOX) // 'sandbox' or 'production'
        ]);
    }

//    public function createPayment($nonce, $amount, $orderId)
//    {
////        $paymentsApi = $this->client->getPaymentsApi();
////
////        $money = new \Square\Models\Money();
////        $amount = $amount * 100;
////        $money->setAmount($amount);
////        $money->setCurrency('USD');
////        $body = new CreatePaymentRequest(
////            $nonce,
////            uniqid(),
////            $money // amount in cents
////        );
////
////        $body->setNote('Payment');
////
////        try {
////            $response = $paymentsApi->createPayment($body);
////            return $response->getResult();
////        } catch (ApiException $e) {
////            throw new \Exception($e->getMessage());
////        }
//
//
//        $sourceId = $nonce;
//        $amount2 = $amount;
//        $currency = 'USD';
//        $note = 'Payment';
//
//        // Convert amount to cents
//        $amountInCents = (int) ($amount2 * 100);
//
////        $money = new Money();
////        $money->setAmount($amountInCents);
////        $money->setCurrency($currency);
//        $money = new Money;
//        $money->setAmount(floatval($amount2)*100);
//        $money->setCurrency('USD');
//        $create_payment_request = new CreatePaymentRequest($sourceId, uniqid());
//        $create_payment_request->setAmountMoney($money);
////        $body = new CreatePaymentRequest(
////            $sourceId,
////            uniqid(),
////            $money // amount in cents
////        );
////
////        $body->setNote($note);
//
//        try {
//            $paymentsApi = $this->client->getPaymentsApi();
//            $response = $paymentsApi->createPayment($create_payment_request);
//            $r = $response->getResult();
//            $payment = $response->getResult()->getPayment();
//            $paymentId = $payment->getId();
////            return $paymentId;
//
////            return $r['payment']['id'];
//            Booking::where('id',$orderId)->update(['payment_id'=>$paymentId]);
//        } catch (ApiException $e) {
//            return $e->getErrors();
//        } catch (Exception $e) {
//            return $e->getMessage();
//        }
//    }
    public function createPayment($nonce, $amount, $orderId)
    {
        $sourceId = $nonce;
        $amountInCents = (int)($amount * 100);

        $money = new Money;
        $money->setAmount($amountInCents);
        $money->setCurrency('USD');

        $create_payment_request = new CreatePaymentRequest($sourceId, uniqid());
        $create_payment_request->setAmountMoney($money);
        $create_payment_request->setNote('Payment');

        try {
            $paymentsApi = $this->client->getPaymentsApi();
            $response = $paymentsApi->createPayment($create_payment_request);

            // Check if the response is successful
            if ($response->isSuccess()) {
                $payment = $response->getResult()->getPayment();
                $paymentId = $payment->getId();

                // Update the booking with the payment ID
                Booking::where('id', $orderId)->update(['payment_id' => $paymentId]);
                return $paymentId;
            } else {
                // Handle the errors returned by Square API
                return $response->getErrors();
            }
        } catch (ApiException $e) {
            // Handle API exception
            return $e->getErrors();
        } catch (Exception $e) {
            // Handle general exception
            return $e->getMessage();
        }
    }

    public function refund($id)
    {

        $booking = Booking::find($id);

        $money = new Money;
        $money->setAmount(floatval($booking->total)*100);
        $money->setCurrency('USD');
//        $money->setPaymentId($booking->payment_id);
//        $create_payment_request = new RefundPaymentRequest($booking->payment_id, uniqid());
//        $create_payment_request->setAmountMoney($money);

        $create_payment_request = new RefundPaymentRequest(uniqid(), $money);
        $create_payment_request->setReason('reason');
        $create_payment_request->setPaymentId($booking->payment_id);

        $apiResponse = $this->client->getRefundsApi()->refundPayment($create_payment_request);

        if ($apiResponse->isSuccess()) {
            Booking::where('id',$id)->update(['status'=>'cancelled']);
            return $apiResponse->getResult();
        } else {
            return $apiResponse->getErrors();
        }
    }
}
