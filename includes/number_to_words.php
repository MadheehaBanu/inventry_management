<?php
function numberToWords($number) {
    $ones = array(
        0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
        6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
        11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
        16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen'
    );
    
    $tens = array(
        0 => '', 2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
        6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'
    );
    
    if ($number == 0) return 'Zero';
    
    $words = '';
    
    if ($number >= 1000000) {
        $millions = intval($number / 1000000);
        $words .= numberToWords($millions) . ' Million ';
        $number %= 1000000;
    }
    
    if ($number >= 1000) {
        $thousands = intval($number / 1000);
        $words .= numberToWords($thousands) . ' Thousand ';
        $number %= 1000;
    }
    
    if ($number >= 100) {
        $hundreds = intval($number / 100);
        $words .= $ones[$hundreds] . ' Hundred ';
        $number %= 100;
    }
    
    if ($number >= 20) {
        $tensDigit = intval($number / 10);
        $onesDigit = $number % 10;
        $words .= $tens[$tensDigit];
        if ($onesDigit > 0) {
            $words .= ' ' . $ones[$onesDigit];
        }
    } elseif ($number > 0) {
        $words .= $ones[$number];
    }
    
    return trim($words);
}

function amountToWords($amount) {
    $amount = number_format($amount, 2, '.', '');
    $parts = explode('.', $amount);
    $rupees = intval($parts[0]);
    $cents = intval($parts[1]);
    
    $result = numberToWords($rupees);
    if ($rupees == 1) {
        $result .= ' Rupee';
    } else {
        $result .= ' Rupees';
    }
    
    if ($cents > 0) {
        $result .= ' and ' . numberToWords($cents);
        if ($cents == 1) {
            $result .= ' Cent';
        } else {
            $result .= ' Cents';
        }
    }
    
    return $result . ' Only';
}
?>