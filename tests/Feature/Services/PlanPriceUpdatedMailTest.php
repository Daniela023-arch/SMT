<?php

use App\Mail\PlanPriceUpdatedMail;

it('muestra el nuevo precio y conserva la fecha del periodo pagado', function () {
    $mail = new PlanPriceUpdatedMail('Ferretería Alfa', 'Básico mensual', '299.00', 'MXN', 'mensual', '03/01/2027', 'https://example.com/contacto');
    $html = $mail->render();
    expect($html)->toContain('Ferretería Alfa', 'Básico mensual', '299.00', '03/01/2027', 'PayPal');
});
