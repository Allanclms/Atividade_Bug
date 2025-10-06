<?php

namespace App\Services;

use App\Repositories\Contracts\PaymentRepositoryInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    protected $paymentRepository;

    public function __construct(PaymentRepositoryInterface $paymentRepository)
    {
        $this->paymentRepository = $paymentRepository;
    }

    public function processTransaction(array $data): array
    {
        // 1. Checagem de fraude
        $fraudResponse = Http::post('https://api.fraude.falsa/check', [
            'amount' => $data['amount'],
            'card'   => $data['card_number'],
        ]);

        if ($fraudResponse->ok() && $fraudResponse->json('fraud') === true) {
            return [
                'message' => 'Transação recusada por fraude.',
                'status'  => 'recusado',
                'payment_id' => null
            ];
        }

        // 2. Lógica de negócio: chamada à API de pagamento
        $apiResponse = Http::post('https://api.pagamentos.falsa/process', [
            'amount' => $data['amount'],
            'card'   => $data['card_number'],
        ]);

        $status = $apiResponse->successful() ? 'aprovado' : 'recusado';

        // 3. Persistência de dados somente se não for fraude
        $payment = $this->paymentRepository->create([
            'amount' => $data['amount'],
            'card_number' => Str::substr($data['card_number'], -4),
            'status' => $status,
        ]);

        return [
            'message' => 'Transação processada com sucesso.',
            'status'  => $status,
            'payment_id' => $payment->id
        ];
    }
}
