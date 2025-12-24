<?php

return [
    'notifications' => [
        'estimate_created' => [
            'id' => 'estimate_created',
            'title' => 'Orçamento Criado',
            'category' => 'Financeiro',
            'default_message' => 'Orçamento #{estimate_number} de {amount} foi criado',
            'variables' => ['estimate_number', 'amount', 'customer_name', 'due_date'],
        ],
        'estimate_sent' => [
            'id' => 'estimate_sent',
            'title' => 'Orçamento Enviado',
            'category' => 'Financeiro',
            'default_message' => 'Orçamento #{estimate_number} foi enviado para {customer_name}',
            'variables' => ['estimate_number', 'amount', 'customer_name', 'sent_date'],
        ],
        'estimate_accepted' => [
            'id' => 'estimate_accepted',
            'title' => 'Orçamento Aceito',
            'category' => 'Financeiro',
            'default_message' => 'Orçamento #{estimate_number} foi aceito por {customer_name}',
            'variables' => ['estimate_number', 'amount', 'customer_name', 'acceptance_date'],
        ],
        'estimate_rejected' => [
            'id' => 'estimate_rejected',
            'title' => 'Orçamento Rejeitado',
            'category' => 'Financeiro',
            'default_message' => 'Orçamento #{estimate_number} foi rejeitado por {customer_name}',
            'variables' => ['estimate_number', 'amount', 'customer_name', 'rejection_date'],
        ],
        'estimate_expired' => [
            'id' => 'estimate_expired',
            'title' => 'Orçamento Expirado',
            'category' => 'Financeiro',
            'default_message' => 'Orçamento #{estimate_number} expirou em {expiration_date}',
            'variables' => ['estimate_number', 'amount', 'customer_name', 'expiration_date'],
        ],
        'invoice_created' => [
            'id' => 'invoice_created',
            'title' => 'Fatura Criada',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} de {amount} foi criada',
            'variables' => ['invoice_number', 'amount', 'customer_name', 'due_date'],
        ],
        'invoice_sent' => [
            'id' => 'invoice_sent',
            'title' => 'Fatura Enviada',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} foi enviada para {customer_name}',
            'variables' => ['invoice_number', 'amount', 'customer_name', 'sent_date'],
        ],
        'invoice_overdue' => [
            'id' => 'invoice_overdue',
            'title' => 'Fatura Vencida',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} de {amount} está vencida desde {overdue_date}',
            'variables' => ['invoice_number', 'amount', 'customer_name', 'overdue_date'],
        ],
        'invoice_paid' => [
            'id' => 'invoice_paid',
            'title' => 'Fatura Paga',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} de {amount} foi paga',
            'variables' => ['invoice_number', 'amount', 'customer_name', 'payment_date'],
        ],
        'invoice_partially_paid' => [
            'id' => 'invoice_partially_paid',
            'title' => 'Fatura Parcialmente Paga',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} recebeu pagamento parcial de {payment_amount}',
            'variables' => ['invoice_number', 'amount', 'payment_amount', 'customer_name'],
        ],
        'invoice_cancelled' => [
            'id' => 'invoice_cancelled',
            'title' => 'Fatura Cancelada',
            'category' => 'Financeiro',
            'default_message' => 'Fatura #{invoice_number} foi cancelada',
            'variables' => ['invoice_number', 'amount', 'customer_name', 'cancellation_date'],
        ],
    ],
];
