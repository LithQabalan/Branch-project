<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice</title>
</head>
<body>

<h2>Invoice #{{ $order->id }}</h2>

<p>Status: {{ $order->status }}</p>


      

<h3>Total: {{ $order->total_price }}</h3>

</body>
</html>