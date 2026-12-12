<?php

if (! function_exists('whatsapp_chat_link')) {
    function whatsapp_chat_link(?string $phone, string $message): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone ?? '');
        if (str_starts_with($digits, '00')) $digits = substr($digits, 2);
        if (strlen($digits) >= 11 && $digits[0] === '0' && ! str_starts_with($digits, '55')) $digits = substr($digits, 1);
        if (strlen($digits) === 10 || strlen($digits) === 11) $digits = '55' . $digits;
        if (strlen($digits) < 12 || strlen($digits) > 15) return null;
        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
    }
}

if (! function_exists('whatsapp_due_message')) {
    function whatsapp_due_message(array $client): string
    {
        $name = trim((string) ($client['name'] ?? ''));
        $greeting = $name !== '' ? 'Olá, ' . $name . '!' : 'Olá!';
        $plan = trim((string) ($client['plan'] ?? ''));
        $planText = $plan !== '' ? ' do plano ' . $plan : '';
        $dueValue = (string) ($client['due_date'] ?? '');
        $dueDate = $dueValue !== '' ? date('d/m/Y', strtotime($dueValue)) : '';
        $amount = 'R$ ' . number_format((float) ($client['price'] ?? 0), 2, ',', '.');

        if ($dueValue !== '' && $dueValue < date('Y-m-d')) {
            return $greeting . ' O vencimento' . $planText . ' consta em ' . $dueDate . '. O valor mensal é ' . $amount . '. Quando puder, responda para conversarmos sobre a renovação.';
        }

        return $greeting . ' Passando para lembrar que o vencimento' . $planText . ' é em ' . ($dueDate ?: 'em breve') . '. O valor é ' . $amount . '. Responda esta mensagem se precisar de ajuda.';
    }
}
