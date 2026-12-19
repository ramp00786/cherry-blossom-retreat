@include('errors.layout', ['code' => $exception->getStatusCode(), 'title' => 'Something went wrong', 'text' => 'Please try again in a moment.'])
