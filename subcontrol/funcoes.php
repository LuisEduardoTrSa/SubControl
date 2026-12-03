<?php
// Fuso horário do Brasil, para que "hoje" seja o mesmo dia do usuário
date_default_timezone_set('America/Sao_Paulo');

// 39.9 -> "R$ 39,90"
function formatarDinheiro($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

// "2026-05-12" (formato do banco) -> "12/05/2026" (formato brasileiro)
function formatarData($data) {
    return date('d/m/Y', strtotime($data));
}

// RN09: converte qualquer periodicidade para quanto ela custa por mês
function custoMensal($valor, $periodicidade) {
    if ($periodicidade == 'trimestral') {
        return $valor / 3;
    } elseif ($periodicidade == 'semestral') {
        return $valor / 6;
    } elseif ($periodicidade == 'anual') {
        return $valor / 12;
    }
    return $valor; // mensal
}

// Quantos dias faltam de hoje até a data (0 = hoje, negativo = já passou)
function diasAte($data) {
    $segundos = strtotime($data) - strtotime('today');
    return (int) round($segundos / 86400); // 86400 = segundos em um dia
}
