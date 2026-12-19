@include('errors.layout', ['code' => $exception->getStatusCode(), 'title' => 'Request not possible', 'text' => 'Please go back and try again.'])
