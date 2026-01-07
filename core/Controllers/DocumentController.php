<?php
class DocumentController {

    public function createInvoice($payload) {

        $items = $payload['items'];
        $whtRate = $payload['wht_rate'] ?? 0;

        $tax = TaxService::calculate($items, $whtRate);
        $number = DocumentNumberService::generate('invoice');

        $docId = Document::create([
            'type' => 'invoice',
            'number' => $number,
            'tenant_id' => $payload['tenant_id'],
            'room_id' => $payload['room_id'],
            'subtotal' => $tax['subtotal'],
            'vat' => $tax['vat'],
            'wht' => $tax['wht'],
            'total' => $tax['total']
        ]);

        return [
            'document_id' => $docId,
            'number' => $number,
            'total' => $tax['total']
        ];
    }
}
