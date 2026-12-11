@php
    $errorCode = method_exists($exception, 'getStatusCode') ? (string) $exception->getStatusCode() : '5xx';
    $errorTitle = 'Ocurrió un problema';
    $errorMessage = 'No pudimos completar esta solicitud por el momento. Vuelve a intentarlo en unos minutos.';
@endphp
@include('errors.page')