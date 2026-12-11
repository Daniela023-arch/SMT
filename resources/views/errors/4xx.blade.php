@php
    $errorCode = method_exists($exception, 'getStatusCode') ? (string) $exception->getStatusCode() : '4xx';
    $errorTitle = 'No pudimos completar tu solicitud';
    $errorMessage = 'Revisa la información e inténtalo de nuevo. Si el problema continúa, contacta al administrador de tu espacio.';
@endphp
@include('errors.page')